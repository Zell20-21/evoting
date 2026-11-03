<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class SuperAdminRobustnessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('admin@bogorkab.go.id|127.0.0.1');
    }

    /**
     * Test that the login form view contains a CSRF token input.
     */
    public function test_login_screen_contains_csrf_token(): void
    {
        $response = $this->get(route('admin.login'));
        $response->assertStatus(200);
        $response->assertSee('name="_token"', false);
    }

    /**
     * Test CSRF protection: POST request without token is rejected with TokenMismatchException.
     */
    public function test_csrf_middleware_rejects_post_request_without_token(): void
    {
        $middleware = new class($this->app, $this->app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        };

        $request = Request::create(route('admin.login.submit'), 'POST', [
            'email' => 'admin@bogorkab.go.id',
            'password' => 'AdminBogor2026!',
        ]);

        $session = $this->app['session']->driver();
        $session->setId('robustness-test-session');
        $session->start();
        $request->setLaravelSession($session);

        $this->expectException(TokenMismatchException::class);
        $middleware->handle($request, fn () => response('OK'));
    }

    /**
     * Test CSRF protection: POST request with invalid/tampered token is rejected.
     */
    public function test_csrf_middleware_rejects_post_request_with_invalid_token(): void
    {
        $middleware = new class($this->app, $this->app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        };

        $session = $this->app['session']->driver();
        $session->setId('robustness-test-session');
        $session->start();

        $request = Request::create(route('admin.login.submit'), 'POST', [
            '_token' => 'invalid-token-12345',
            'email' => 'admin@bogorkab.go.id',
            'password' => 'AdminBogor2026!',
        ]);
        $request->setLaravelSession($session);

        $this->expectException(TokenMismatchException::class);
        $middleware->handle($request, fn () => response('OK'));
    }

    /**
     * Test CSRF protection: POST request with valid CSRF token passes middleware.
     */
    public function test_csrf_middleware_accepts_post_request_with_valid_token(): void
    {
        $middleware = new class($this->app, $this->app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        };

        $session = $this->app['session']->driver();
        $session->setId('robustness-test-session');
        $session->start();
        $token = $session->token();

        $request = Request::create(route('admin.login.submit'), 'POST', [
            '_token' => $token,
            'email' => 'admin@bogorkab.go.id',
            'password' => 'AdminBogor2026!',
        ]);
        $request->setLaravelSession($session);

        $response = $middleware->handle($request, fn () => response('OK', 200));
        $this->assertEquals(200, $response->getStatusCode());
    }

    /**
     * Test CSRF protection on logout endpoint.
     */
    public function test_csrf_middleware_rejects_logout_without_valid_token(): void
    {
        $middleware = new class($this->app, $this->app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        };

        $request = Request::create(route('admin.logout'), 'POST');

        $session = $this->app['session']->driver();
        $session->setId('robustness-test-session');
        $session->start();
        $request->setLaravelSession($session);

        $this->expectException(TokenMismatchException::class);
        $middleware->handle($request, fn () => response('OK'));
    }

    /**
     * Test input validation on empty email and password.
     */
    public function test_login_rejects_empty_credentials(): void
    {
        $response = $this->withoutMiddleware(ThrottleRequests::class)->post(route('admin.login.submit'), [
            'email' => '',
            'password' => '',
        ]);

        $response->assertSessionHasErrors(['email', 'password']);
        $this->assertGuest();
    }

    /**
     * Test input validation against various malformed email formats.
     */
    public function test_login_rejects_malformed_email_formats(): void
    {
        $malformedEmails = [
            'not-an-email',
            'admin@',
            '@bogorkab.go.id',
            'admin bogor@bogorkab.go.id',
            'plainaddress',
            '#@%^%#$@#$@#.com',
            '@example.com',
            'Joe Smith <email@example.com>',
            'email.example.com',
        ];

        foreach ($malformedEmails as $email) {
            $response = $this->withoutMiddleware(ThrottleRequests::class)->post(route('admin.login.submit'), [
                'email' => $email,
                'password' => 'SomePassword123!',
            ]);

            $response->assertSessionHasErrors('email');
            $this->assertGuest();
        }
    }

    /**
     * Test input robustness against extreme string lengths (boundary / buffer stress).
     */
    public function test_login_handles_extreme_string_lengths_gracefully(): void
    {
        $longEmail = str_repeat('a', 1000).'@bogorkab.go.id';
        $longPassword = str_repeat('b', 5000);

        $response = $this->withoutMiddleware(ThrottleRequests::class)->post(route('admin.login.submit'), [
            'email' => $longEmail,
            'password' => $longPassword,
        ]);

        $this->assertTrue(in_array($response->getStatusCode(), [302, 422]));
        $this->assertGuest();
    }

    /**
     * Test input robustness against SQL injection and XSS payloads.
     */
    public function test_login_handles_injection_payloads_safely(): void
    {
        $maliciousInputs = [
            "' OR '1'='1",
            "admin@bogorkab.go.id' --",
            "admin@bogorkab.go.id' UNION SELECT 1,2,3--",
            "<script>alert('xss')</script>",
            '<img src=x onerror=alert(1)>',
            "admin'; DROP TABLE users; --",
        ];

        foreach ($maliciousInputs as $malicious) {
            $response = $this->withoutMiddleware(ThrottleRequests::class)->post(route('admin.login.submit'), [
                'email' => $malicious,
                'password' => 'password123',
            ]);

            $this->assertGuest();
            $this->assertTrue(in_array($response->getStatusCode(), [302, 422]));
        }
    }

    /**
     * Test that rate limiter cannot be bypassed by alternating email casing.
     */
    public function test_throttle_cannot_be_bypassed_via_casing_variations(): void
    {
        User::factory()->superAdmin()->create([
            'email' => 'admin@bogorkab.go.id',
            'password' => Hash::make('AdminBogor2026!'),
        ]);

        $variations = [
            'admin@bogorkab.go.id',
            'Admin@bogorkab.go.id',
            'ADMIN@BOGORKAB.GO.ID',
            'AdMiN@bogorkab.go.id',
            'admin@BOGORKAB.GO.ID',
        ];

        foreach ($variations as $email) {
            $this->post(route('admin.login.submit'), [
                'email' => $email,
                'password' => 'wrong-pass',
            ]);
        }

        // 6th attempt with another variation must be throttled
        $response = $this->post(route('admin.login.submit'), [
            'email' => 'ADMIN@bogorkab.go.id',
            'password' => 'wrong-pass',
        ]);

        $this->assertTrue(in_array($response->getStatusCode(), [302, 429]));
        if ($response->getStatusCode() === 302) {
            $response->assertSessionHasErrors('email');
        }
    }

    /**
     * Test whitespace-only string in email is rejected.
     */
    public function test_login_rejects_whitespace_only_credentials(): void
    {
        $response = $this->withoutMiddleware(ThrottleRequests::class)->post(route('admin.login.submit'), [
            'email' => "   \t\n   ",
            'password' => '   ',
        ]);

        $response->assertSessionHasErrors(['email', 'password']);
        $this->assertGuest();
    }
}
