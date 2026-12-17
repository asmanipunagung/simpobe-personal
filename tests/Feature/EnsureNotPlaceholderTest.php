<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureNotPlaceholder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class EnsureNotPlaceholderTest extends TestCase
{
    use RefreshDatabase;

    private function placeholder(): User
    {
        $u = User::factory()->create();
        $u->forceFill(['is_placeholder' => true, 'remember_token' => 'abc'])->save();

        return $u->fresh();
    }

    public function test_logged_in_placeholder_is_logged_out_on_next_http_request(): void
    {
        $this->actingAs($this->placeholder())->get('/dashboard')->assertRedirect(route('login'));
        $this->assertGuest('web');
    }

    public function test_placeholder_is_rejected_on_livewire_update(): void
    {
        $this->actingAs($this->placeholder())
            ->postJson('/livewire/update', ['components' => []])
            ->assertStatus(401);
        $this->assertGuest();
    }

    public function test_middleware_is_livewire_persistent(): void
    {
        $this->assertContains(EnsureNotPlaceholder::class, Livewire::getPersistentMiddleware());
    }

    public function test_regular_user_is_unaffected(): void
    {
        $this->actingAs(User::factory()->create())->get('/dashboard')->assertOk();
        $this->assertAuthenticated();
    }

    public function test_migration_clears_remember_token_only_for_placeholders(): void
    {
        $p = $this->placeholder();
        $n = User::factory()->create();
        $n->forceFill(['remember_token' => 'keep'])->save();

        (require base_path('database/migrations/2026_12_17_000004_clear_remember_token_on_placeholder_users.php'))->up();

        $this->assertNull(DB::table('users')->where('id', $p->id)->value('remember_token'));
        $this->assertSame('keep', DB::table('users')->where('id', $n->id)->value('remember_token'));
    }
}
