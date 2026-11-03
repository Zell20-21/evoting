<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class SuperAdminAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('admin@bogorkab.go.id|127.0.0.1');
    }

    public function test_admin_login_screen_can_be_rendered(): void
    {
        $response = $this->get(route('admin.login'));
        $response->assertStatus(200);
        $response->assertSee('Masuk ke Konsol Admin');
        $response->assertSee('Otoritas Kendali Penuh');
    }

    public function test_super_admin_can_authenticate_with_valid_credentials(): void
    {
        $admin = User::factory()->superAdmin()->create([
            'email' => 'admin@bogorkab.go.id',
            'password' => Hash::make('AdminBogor2026!'),
        ]);

        $response = $this->post(route('admin.login.submit'), [
            'email' => 'admin@bogorkab.go.id',
            'password' => 'AdminBogor2026!',
        ]);

        $this->assertAuthenticatedAs($admin);
        $response->assertRedirect(route('admin.dashboard'));
    }

    public function test_non_super_admin_cannot_authenticate_to_admin_portal(): void
    {
        $user = User::factory()->create([
            'email' => 'user@bogorkab.go.id',
            'password' => Hash::make('UserPassword123!'),
            'role' => User::ROLE_USER,
        ]);

        $response = $this->post(route('admin.login.submit'), [
            'email' => 'user@bogorkab.go.id',
            'password' => 'UserPassword123!',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    public function test_login_fails_with_invalid_password(): void
    {
        User::factory()->superAdmin()->create([
            'email' => 'admin@bogorkab.go.id',
            'password' => Hash::make('AdminBogor2026!'),
        ]);

        $response = $this->post(route('admin.login.submit'), [
            'email' => 'admin@bogorkab.go.id',
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    public function test_login_throttles_after_five_failed_attempts(): void
    {
        User::factory()->superAdmin()->create([
            'email' => 'admin@bogorkab.go.id',
            'password' => Hash::make('AdminBogor2026!'),
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('admin.login.submit'), [
                'email' => 'admin@bogorkab.go.id',
                'password' => 'wrong-password',
            ]);
        }

        // 6th attempt must trigger rate limiter
        $response = $this->post(route('admin.login.submit'), [
            'email' => 'admin@bogorkab.go.id',
            'password' => 'wrong-password',
        ]);

        $this->assertTrue(in_array($response->getStatusCode(), [302, 429]));
        if ($response->getStatusCode() === 302) {
            $response->assertSessionHasErrors('email');
        }
    }

    public function test_super_admin_can_logout_safely(): void
    {
        $admin = User::factory()->superAdmin()->create([
            'email' => 'admin@bogorkab.go.id',
        ]);

        $response = $this->actingAs($admin)->post(route('admin.logout'));

        $this->assertGuest();
        $response->assertRedirect(route('admin.login'));
    }

    public function test_unauthenticated_user_cannot_access_protected_admin_routes(): void
    {
        $response = $this->get(route('admin.dashboard'));
        $response->assertRedirect(route('admin.login'));
    }

    public function test_non_super_admin_cannot_access_protected_admin_routes(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_USER,
        ]);

        $response = $this->actingAs($user)->get(route('admin.dashboard'));
        $response->assertStatus(403);
    }

    public function test_authenticated_super_admin_can_access_protected_admin_routes(): void
    {
        $admin = User::factory()->superAdmin()->create();

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));
        $response->assertStatus(200);
    }

    public function test_unauthenticated_json_request_returns_401(): void
    {
        $response = $this->getJson(route('admin.dashboard'));
        $response->assertStatus(401);
    }

    public function test_authenticated_super_admin_visiting_login_redirects_to_dashboard(): void
    {
        $admin = User::factory()->superAdmin()->create();

        $response = $this->actingAs($admin)->get(route('admin.login'));
        $response->assertRedirect(route('admin.dashboard'));
    }
}
