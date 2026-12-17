<?php

namespace Tests\Feature;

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

    public function test_authenticated_user_can_access_api_routes(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/mahasiswa')->assertOk();
        $this->getJson('/api/dosen-profil')->assertOk();
    }
}
