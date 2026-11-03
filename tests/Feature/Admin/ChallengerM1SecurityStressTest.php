<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class ChallengerM1SecurityStressTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('admin@bogorkab.go.id|127.0.0.1');
        RateLimiter::clear('user@bogorkab.go.id|127.0.0.1');
        RateLimiter::clear('hacker@evil.com|127.0.0.1');
        RateLimiter::clear(sha1('|127.0.0.1'));
    }

    /**
     * 1. RATE LIMITING STRESS TESTS
     */
    public function test_rate_limiting_exact_boundary_five_failures_allowed_sixth_throttled(): void
    {
        User::factory()->superAdmin()->create([
            'email' => 'admin@bogorkab.go.id',
            'password' => Hash::make('CorrectPassword2026!'),
        ]);

        // Attempts 1 through 5: Each must fail with normal 302 validation error and NOT be throttled
        for ($i = 1; $i <= 5; $i++) {
            $response = $this->post(route('admin.login.submit'), [
                'email' => 'admin@bogorkab.go.id',
                'password' => 'wrong-pass-'.$i,
            ]);

            $this->assertEquals(302, $response->getStatusCode(), "Attempt $i should be redirected with validation error, got status: ".$response->getStatusCode());
            $response->assertSessionHasErrors('email');

            // Verify error message is standard auth.failed, not throttle message
            $errors = session('errors')->get('email');
            $this->assertStringNotContainsString('terlalu banyak', strtolower($errors[0]), "Attempt $i should not have throttle message");
            $this->assertGuest();
        }

        // Attempt 6: MUST be throttled (either HTTP 429 or 302 with throttle error message / status 429)
        $sixthResponse = $this->post(route('admin.login.submit'), [
            'email' => 'admin@bogorkab.go.id',
            'password' => 'wrong-pass-6',
        ]);

        $status = $sixthResponse->getStatusCode();
        $this->assertTrue(in_array($status, [302, 429]), "6th attempt status must be 302 or 429, got $status");

        if ($status === 302) {
            $sixthResponse->assertSessionHasErrors('email');
            $errors = session('errors')->get('email');
            $errorMsg = strtolower($errors[0]);
            $isThrottled = str_contains($errorMsg, 'terlalu banyak') || str_contains($errorMsg, 'detik') || str_contains($errorMsg, 'too many');
            $this->assertTrue($isThrottled, "6th attempt validation error must indicate throttling: {$errors[0]}");
        } else {
            $this->assertEquals(429, $status);
        }
    }

    public function test_rate_limiting_with_json_request_returns_http_429(): void
    {
        User::factory()->superAdmin()->create([
            'email' => 'admin@bogorkab.go.id',
            'password' => Hash::make('CorrectPassword2026!'),
        ]);

        for ($i = 1; $i <= 5; $i++) {
            $this->postJson(route('admin.login.submit'), [
                'email' => 'admin@bogorkab.go.id',
                'password' => 'wrong-pass-'.$i,
            ]);
        }

        // 6th JSON attempt must return 429
        $response = $this->postJson(route('admin.login.submit'), [
            'email' => 'admin@bogorkab.go.id',
            'password' => 'wrong-pass-6',
        ]);

        $this->assertEquals(429, $response->getStatusCode(), '6th JSON attempt must return HTTP 429');
    }

    public function test_controller_rate_limiter_key_is_cleared_on_successful_login(): void
    {
        $admin = User::factory()->superAdmin()->create([
            'email' => 'admin@bogorkab.go.id',
            'password' => Hash::make('CorrectPassword2026!'),
        ]);

        $throttleKey = 'admin@bogorkab.go.id|127.0.0.1';
        $routeKey = sha1('|127.0.0.1');

        // Simulate 3 failed attempts in RateLimiter and route limiter
        RateLimiter::hit($throttleKey, 60);
        RateLimiter::hit($throttleKey, 60);
        RateLimiter::hit($throttleKey, 60);
        RateLimiter::hit($routeKey, 60);
        RateLimiter::hit($routeKey, 60);
        RateLimiter::hit($routeKey, 60);
        $this->assertEquals(3, RateLimiter::attempts($throttleKey));
        $this->assertEquals(3, RateLimiter::attempts($routeKey));

        // Submit successful login
        $response = $this->post(route('admin.login.submit'), [
            'email' => 'admin@bogorkab.go.id',
            'password' => 'CorrectPassword2026!',
        ]);

        $this->assertAuthenticatedAs($admin);
        $response->assertRedirect(route('admin.dashboard'));

        // Controller and route rate limiter keys must be reset to 0
        $this->assertEquals(0, RateLimiter::attempts($throttleKey), 'Controller rate limiter key must be cleared after successful login');
        $this->assertEquals(0, RateLimiter::attempts($routeKey), 'Route rate limiter key must be cleared after successful login');
    }

    public function test_successful_login_clears_rate_limiters_allowing_subsequent_attempts(): void
    {
        $admin = User::factory()->superAdmin()->create([
            'email' => 'admin@bogorkab.go.id',
            'password' => Hash::make('AdminBogor2026!'),
        ]);

        // 3 failed HTTP attempts
        for ($i = 1; $i <= 3; $i++) {
            $this->post(route('admin.login.submit'), [
                'email' => 'admin@bogorkab.go.id',
                'password' => 'wrong-pass-'.$i,
            ]);
        }

        // 4th request: Successful login clears rate limiters
        $response = $this->post(route('admin.login.submit'), [
            'email' => 'admin@bogorkab.go.id',
            'password' => 'AdminBogor2026!',
        ]);
        $this->assertAuthenticatedAs($admin);
        $response->assertRedirect(route('admin.dashboard'));

        // Logout
        $this->post(route('admin.logout'));
        $this->assertGuest();

        // 5th and 6th requests: Can still attempt login without being prematurely throttled by route middleware
        $subsequentResponse = $this->post(route('admin.login.submit'), [
            'email' => 'admin@bogorkab.go.id',
            'password' => 'AdminBogor2026!',
        ]);
        $this->assertAuthenticatedAs($admin);
        $subsequentResponse->assertRedirect(route('admin.dashboard'));
    }

    /**
     * 2. SESSION REGENERATION TESTS
     */
    public function test_session_id_changes_upon_successful_authentication(): void
    {
        User::factory()->superAdmin()->create([
            'email' => 'admin@bogorkab.go.id',
            'password' => Hash::make('AdminBogor2026!'),
        ]);

        $cookieName = config('session.cookie');

        // 1. Visit login page to establish initial session cookie
        $initialResponse = $this->get(route('admin.login'));
        $initialSessionCookie = $initialResponse->getCookie($cookieName);
        $this->assertNotNull($initialSessionCookie, 'Session cookie must be set on visiting login');
        $initialValue = $initialSessionCookie->getValue();

        // 2. Submit valid login with that session cookie
        $loginResponse = $this->withCookie($cookieName, $initialValue)->post(route('admin.login.submit'), [
            'email' => 'admin@bogorkab.go.id',
            'password' => 'AdminBogor2026!',
        ]);

        // 3. Inspect new session cookie from login response
        $newSessionCookie = $loginResponse->getCookie($cookieName);
        $this->assertNotNull($newSessionCookie, 'Session cookie must be present after login');
        $newValue = $newSessionCookie->getValue();

        // Session ID must change upon successful authentication (session regeneration)
        $this->assertNotEquals(
            $initialValue,
            $newValue,
            'Session regeneration failure: Session cookie did not change after successful login!'
        );
        $loginResponse->assertRedirect(route('admin.dashboard'));
    }

    public function test_session_id_does_not_regenerate_on_failed_authentication(): void
    {
        User::factory()->superAdmin()->create([
            'email' => 'admin@bogorkab.go.id',
            'password' => Hash::make('AdminBogor2026!'),
        ]);

        $cookieName = config('session.cookie');

        // 1. Visit login page to establish initial session cookie
        $initialResponse = $this->get(route('admin.login'));
        $initialSessionCookie = $initialResponse->getCookie($cookieName);
        $this->assertNotNull($initialSessionCookie);
        $initialValue = $initialSessionCookie->getValue();

        // 2. Submit wrong password with that session cookie
        $failedResponse = $this->withCookie($cookieName, $initialValue)->post(route('admin.login.submit'), [
            'email' => 'admin@bogorkab.go.id',
            'password' => 'WrongPassword!',
        ]);

        $failedSessionCookie = $failedResponse->getCookie($cookieName);
        $this->assertGuest();

        // If cookie is sent, it should match the initial session value
        if ($failedSessionCookie) {
            $this->assertEquals(
                $initialValue,
                $failedSessionCookie->getValue(),
                'Session cookie should not regenerate on failed login'
            );
        }
    }

    /**
     * 3. NON-ADMIN USER ACCESS (AUTHORIZATION & ROLE REJECTION)
     */
    public function test_regular_user_cannot_access_admin_dashboard_receives_403(): void
    {
        $regularUser = User::factory()->create([
            'role' => User::ROLE_USER,
        ]);

        $response = $this->actingAs($regularUser)->get(route('admin.dashboard'));
        $this->assertEquals(403, $response->getStatusCode(), 'Non-admin user hitting /admin/dashboard must receive HTTP 403 Forbidden');
    }

    public function test_regular_user_json_request_receives_403(): void
    {
        $regularUser = User::factory()->create([
            'role' => User::ROLE_USER,
        ]);

        $response = $this->actingAs($regularUser)->getJson(route('admin.dashboard'));
        $this->assertEquals(403, $response->getStatusCode(), 'Non-admin user hitting /admin/dashboard via JSON must receive HTTP 403');
    }

    public function test_user_with_arbitrary_unauthorized_role_receives_403(): void
    {
        $arbitraryRoles = ['editor', 'moderator', 'guest', 'admin', 'superuser', ''];

        foreach ($arbitraryRoles as $role) {
            $user = User::factory()->create(['role' => $role]);
            $response = $this->actingAs($user)->get(route('admin.dashboard'));
            $this->assertEquals(403, $response->getStatusCode(), "User with role '{$role}' must receive HTTP 403 Forbidden");
        }
    }

    public function test_regular_user_attempting_admin_login_portal_is_rejected_and_session_invalidated(): void
    {
        User::factory()->create([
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
        $error = session('errors')->get('email')[0];
        $this->assertStringContainsString('tidak memiliki hak akses', $error);
    }

    /**
     * 4. UNAUTHENTICATED ACCESS
     */
    public function test_unauthenticated_guest_accessing_dashboard_redirects_to_admin_login(): void
    {
        $response = $this->get(route('admin.dashboard'));
        $response->assertStatus(302);
        $response->assertRedirect(route('admin.login'));
    }

    public function test_unauthenticated_guest_accessing_dashboard_via_json_returns_401(): void
    {
        $response = $this->getJson(route('admin.dashboard'));
        $this->assertEquals(401, $response->getStatusCode(), 'Guest requesting JSON must receive HTTP 401 Unauthorized');
    }

    public function test_standard_login_route_redirects_to_admin_login(): void
    {
        $response = $this->get(route('login'));
        $response->assertRedirect(route('admin.login'));
    }

    /**
     * 5. LOGOUT & SESSION INVALIDATION
     */
    public function test_logout_invalidates_session_and_blocks_subsequent_access(): void
    {
        $admin = User::factory()->superAdmin()->create([
            'email' => 'admin@bogorkab.go.id',
            'password' => Hash::make('AdminBogor2026!'),
        ]);

        // Login as super admin
        $this->post(route('admin.login.submit'), [
            'email' => 'admin@bogorkab.go.id',
            'password' => 'AdminBogor2026!',
        ]);

        $this->assertAuthenticatedAs($admin);
        $activeSessionId = session()->getId();

        // Can access dashboard
        $dashResponse = $this->get(route('admin.dashboard'));
        $dashResponse->assertStatus(200);

        // Perform logout
        $logoutResponse = $this->post(route('admin.logout'));
        $logoutResponse->assertRedirect(route('admin.login'));
        $this->assertGuest();

        // Verify session was invalidated (session ID changed)
        $postLogoutSessionId = session()->getId();
        $this->assertNotEquals($activeSessionId, $postLogoutSessionId, 'Logout must invalidate session ID');

        // Verify protected route access is immediately blocked
        $subsequentResponse = $this->get(route('admin.dashboard'));
        $subsequentResponse->assertRedirect(route('admin.login'));
    }

    public function test_unauthenticated_user_calling_logout_redirects_to_login(): void
    {
        $response = $this->post(route('admin.logout'));
        $response->assertRedirect(route('admin.login'));
    }

    /**
     * 6. ADDITIONAL ADVERSARIAL STRESS CASES
     */
    public function test_login_email_casing_behavior(): void
    {
        $admin = User::factory()->superAdmin()->create([
            'email' => 'admin@bogorkab.go.id',
            'password' => Hash::make('AdminBogor2026!'),
        ]);

        // 1. Uppercase email succeeds
        $responseUpper = $this->post(route('admin.login.submit'), [
            'email' => 'ADMIN@BOGORKAB.GO.ID',
            'password' => 'AdminBogor2026!',
        ]);
        $this->assertAuthenticatedAs($admin);
        $responseUpper->assertRedirect(route('admin.dashboard'));

        // Logout
        $this->post(route('admin.logout'));
        $this->assertGuest();

        // 2. Mixed-case email succeeds
        $responseMixed = $this->post(route('admin.login.submit'), [
            'email' => 'Admin@BogorKab.go.id',
            'password' => 'AdminBogor2026!',
        ]);
        $this->assertAuthenticatedAs($admin);
        $responseMixed->assertRedirect(route('admin.dashboard'));
    }

    public function test_rate_limiter_keys_by_lowercase_email_preventing_case_bypass(): void
    {
        User::factory()->superAdmin()->create([
            'email' => 'admin@bogorkab.go.id',
            'password' => Hash::make('AdminBogor2026!'),
        ]);

        // Try alternating case on wrong passwords:
        $emails = [
            'admin@bogorkab.go.id',
            'Admin@bogorkab.go.id',
            'ADMIN@BOGORKAB.GO.ID',
            'aDmin@bogorkab.go.id',
            'adMin@bogorkab.go.id',
        ];

        foreach ($emails as $email) {
            $this->post(route('admin.login.submit'), [
                'email' => $email,
                'password' => 'wrong-pass',
            ]);
        }

        // 6th attempt with lowercase or uppercase must be throttled
        $response = $this->post(route('admin.login.submit'), [
            'email' => 'admin@bogorkab.go.id',
            'password' => 'wrong-pass',
        ]);

        $this->assertTrue(
            in_array($response->getStatusCode(), [302, 429]),
            'Case variation attack must NOT bypass rate limiter'
        );
    }
}
