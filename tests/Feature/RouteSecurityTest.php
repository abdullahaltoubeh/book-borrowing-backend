<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Audits every API route, so a newly added endpoint cannot ship unprotected.
 */
class RouteSecurityTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const PUBLIC_ROUTES = ['v1.auth.register', 'v1.auth.login'];

    public function test_every_api_route_requires_a_token_except_register_and_login(): void
    {
        foreach ($this->apiRoutes() as $route) {
            $middleware = $route->gatherMiddleware();

            if (in_array($route->getName(), self::PUBLIC_ROUTES, true)) {
                $this->assertNotContains('auth:sanctum', $middleware);
                $this->assertContains('throttle:auth', $middleware, "{$route->uri()} must be rate limited");

                continue;
            }

            $this->assertContains('auth:sanctum', $middleware, "{$route->uri()} is not protected by auth:sanctum");
        }
    }

    public function test_admin_routes_are_restricted_to_the_admin_role(): void
    {
        $adminRoutes = $this->apiRoutes()->filter(fn (RoutingRoute $r) => str_starts_with($r->uri(), 'api/v1/admin/'));

        $this->assertGreaterThan(15, $adminRoutes->count());

        foreach ($adminRoutes as $route) {
            $this->assertContains('role:admin', $route->gatherMiddleware(), "{$route->uri()} is missing role:admin");
        }
    }

    public function test_borrower_routes_are_restricted_to_the_borrower_role(): void
    {
        $borrowerRoutes = $this->apiRoutes()->filter(
            fn (RoutingRoute $r) => str_starts_with($r->getName(), 'v1.orders.') || str_starts_with($r->getName(), 'v1.favorites.'),
        );

        $this->assertGreaterThan(5, $borrowerRoutes->count());

        foreach ($borrowerRoutes as $route) {
            $this->assertContains('role:borrower', $route->gatherMiddleware(), "{$route->uri()} is missing role:borrower");
        }
    }

    public function test_requests_without_a_token_are_rejected_on_every_protected_route(): void
    {
        foreach ($this->protectedRoutes() as [$method, $uri]) {
            $this->json($method, $uri)->assertUnauthorized();
        }
    }

    public function test_a_borrower_is_forbidden_on_every_admin_route(): void
    {
        $this->actingAsBorrower();

        foreach ($this->protectedRoutes() as [$method, $uri]) {
            if (str_starts_with($uri, '/api/v1/admin/')) {
                $this->json($method, $uri)->assertForbidden();
            }
        }
    }

    /**
     * @return Collection<int, RoutingRoute>
     */
    private function apiRoutes(): Collection
    {
        return collect(Route::getRoutes()->getRoutes())
            ->filter(fn (RoutingRoute $r) => str_starts_with($r->uri(), 'api/'));
    }

    /**
     * Every protected route with its parameters set to an id that does not exist,
     * proving that authentication and role checks run before any database lookup.
     *
     * @return list<array{string, string}>
     */
    private function protectedRoutes(): array
    {
        return $this->apiRoutes()
            ->reject(fn (RoutingRoute $r) => in_array($r->getName(), self::PUBLIC_ROUTES, true))
            ->map(fn (RoutingRoute $r) => [
                collect($r->methods())->reject(fn ($m) => $m === 'HEAD')->first(),
                '/'.preg_replace('/\{[^}]+\}/', '999999', $r->uri()),
            ])
            ->values()
            ->all();
    }
}
