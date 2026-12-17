<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureUserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LivewirePersistentRoleMiddlewareP1BTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, int $level = 0): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role, 'level' => $level])->save();

        return $user->fresh();
    }

    public function test_role_middleware_is_registered_as_livewire_persistent_middleware(): void
    {
        $this->assertContains(EnsureUserRole::class, Livewire::getPersistentMiddleware());
    }

    public function test_livewire_update_with_admin_snapshot_is_rejected_for_non_admin_session(): void
    {
        config(['simpobe.personal_mode' => false]);

        $admin = $this->makeUser('admin', 1);
        $html = $this->actingAs($admin)->get('/sessions')->assertOk()->getContent();

        preg_match_all('/wire:snapshot="([^"]+)"/', $html, $matches);
        $snapshot = collect($matches[1])
            ->map(fn ($raw) => html_entity_decode($raw, ENT_QUOTES))
            ->first(fn ($raw) => str_contains($raw, 'session-manager'));
        $this->assertNotNull($snapshot, 'snapshot SessionManager tidak ditemukan');

        $payload = ['components' => [['snapshot' => $snapshot, 'updates' => ['search' => 'x'], 'calls' => []]]];

        // Sesi yang sama sebagai admin: diterima.
        $this->actingAs($admin)->postJson('/livewire/update', $payload)->assertOk();

        // Dosen memakai snapshot yang sama: ditolak oleh middleware persisten.
        $dosen = $this->makeUser('dosen', 0);
        $this->actingAs($dosen)->postJson('/livewire/update', $payload)->assertForbidden();
    }
}
