<?php

namespace Tests\Feature;

use App\Models\DosenProfil;
use App\Models\Mahasiswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Route /api/* yang sengaja publik (saat ini tidak ada).
     *
     * @var list<string>
     */
    private const PUBLIC_API_URIS = [];

    /**
     * @return list<Route>
     */
    private function apiGetRoutes(): array
    {
        return collect(RouteFacade::getRoutes()->getRoutes())
            ->filter(fn (Route $route) => str_starts_with($route->uri(), 'api/')
                && in_array('GET', $route->methods(), true)
                && ! in_array($route->uri(), self::PUBLIC_API_URIS, true))
            ->values()
            ->all();
    }

    public function test_every_api_route_returns_401_for_anonymous_requests(): void
    {
        $routes = $this->apiGetRoutes();
        $this->assertNotEmpty($routes);

        foreach ($routes as $route) {
            $this->getJson('/'.$route->uri())->assertUnauthorized();
        }
    }

    public function test_sensitive_endpoints_do_not_leak_data_to_anonymous_requests(): void
    {
        foreach (['/api/mahasiswa', '/api/dosen-profil'] as $uri) {
            $this->getJson($uri)
                ->assertUnauthorized()
                ->assertJsonMissingPath('0');
        }
    }

    public function test_non_privileged_user_cannot_read_personal_data_via_api(): void
    {
        $dosen = User::factory()->create();
        $dosen->forceFill(['role' => 'dosen', 'level' => 0])->save();
        Sanctum::actingAs($dosen->fresh());

        $this->getJson('/api/mahasiswa')->assertForbidden();
        $this->getJson('/api/dosen-profil')->assertForbidden();
        $this->getJson('/api/prodi')->assertOk();
    }

    public function test_authorized_roles_can_read_personal_data_but_nik_is_hidden(): void
    {
        Mahasiswa::create(['nim' => '2401', 'nama' => 'A', 'angkatan' => '2024', 'prodi' => 'Informatika', 'kelas' => 'REG']);
        $target = User::factory()->create();
        DosenProfil::create(['user_id' => $target->id, 'nik' => '3201999999999999', 'nidn' => '0011', 'prodi' => 'Informatika', 'fakultas' => 'Teknik']);

        foreach (['admin' => 1, 'kaprodi' => 0, 'sekprodi' => 0, 'dekan' => 0] as $role => $level) {
            $user = User::factory()->create();
            $user->forceFill(['role' => $role, 'level' => $level])->save();
            Sanctum::actingAs($user->fresh());

            $this->getJson('/api/mahasiswa')->assertOk()->assertJsonFragment(['nim' => '2401']);
            $res = $this->getJson('/api/dosen-profil')->assertOk()->assertJsonFragment(['nidn' => '0011', 'prodi' => 'Informatika', 'fakultas' => 'Teknik']);
            $this->assertStringNotContainsString('3201999999999999', $res->getContent());
        }
    }
}
