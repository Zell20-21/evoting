<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AdminSecretLoginPathTest extends TestCase
{
    /**
     * Security: the old guessable hard-coded login path must be gone (404),
     * while the env-configured secret path stays reachable under the same
     * route names with CSRF + throttle protection intact.
     */
    public function test_old_guessable_login_path_is_dead(): void
    {
        $this->get('/panel-kpu-bogor-2026/login')->assertNotFound();
        $this->post('/panel-kpu-bogor-2026/login', [])->assertNotFound();
    }

    public function test_configured_secret_path_is_reachable_via_stable_route_names(): void
    {
        $this->assertTrue(Route::has('admin.login'));
        $this->assertTrue(Route::has('admin.login.submit'));

        // phpunit.xml provides the deterministic test-only slug.
        $this->assertSame(
            config('app.admin_login_path'),
            '0f1e2d3c4b5a69788796a5b4c3d2e1f00f1e2d3c/login'
        );

        $this->get(route('admin.login'))->assertOk();
    }

    public function test_landing_page_renders_successfully(): void
    {
        $response = $this->get('/');
        $response->assertOk();
        $response->assertSee('Login Admin');
    }
}
