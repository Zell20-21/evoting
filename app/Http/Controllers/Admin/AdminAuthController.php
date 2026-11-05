<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminAuthController extends Controller
{
    /**
     * Display the admin login form.
     */
    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check() && Auth::user()->isSuperAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        // Uniform 404: a logged-in non-superadmin must not learn the admin entry
        // point exists; only guests arriving via the header button proceed.
        abort_if(Auth::check(), 404);

        return view('admin.auth.login');
    }

    /**
     * Handle an incoming admin authentication request.
     *
     * @throws ValidationException
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $credentials['email'] = Str::lower($credentials['email']);

        $this->ensureIsNotRateLimited($request);

        $remember = $request->boolean('remember');

        if (! Auth::attempt($credentials, $remember)) {
            AuditLog::record(
                action: 'admin.login.failed',
                description: 'Upaya masuk admin gagal.'
            );

            RateLimiter::hit($this->throttleKey($request), 60);

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        // Verify that the authenticated user possesses the Super Admin role
        if (! Auth::user()->isSuperAdmin()) {
            AuditLog::record(
                action: 'admin.login.denied',
                description: 'Akses admin ditolak karena peran tidak memadai.',
                target: Auth::user()
            );

            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            RateLimiter::hit($this->throttleKey($request), 60);

            throw ValidationException::withMessages([
                'email' => 'Akses ditolak. Akun ini tidak memiliki hak akses Super Admin.',
            ]);
        }

        RateLimiter::clear($this->throttleKey($request));

        // Also clear route-level throttle key if present
        $routeKey = sha1($request->route()?->getDomain().'|'.$request->ip());
        RateLimiter::clear($routeKey);

        $request->session()->regenerate();

        AuditLog::record(
            action: 'admin.login',
            description: 'Super Admin berhasil masuk.',
            target: Auth::user()
        );

        return redirect()->intended(route('admin.dashboard'));
    }

    /**
     * Log the admin user out of the application.
     */
    public function logout(Request $request): RedirectResponse
    {
        AuditLog::record(
            action: 'admin.logout',
            description: 'Super Admin keluar dari konsol admin.',
            target: Auth::user()
        );

        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // Fail closed when the admin login path is not configured.
        if (! Route::has('admin.login')) {
            return redirect('/');
        }

        return redirect()->route('admin.login');
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws ValidationException
     */
    protected function ensureIsNotRateLimited(Request $request): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey($request), 5)) {
            return;
        }

        $seconds = RateLimiter::availableIn($this->throttleKey($request));

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => (int) ceil($seconds / 60),
            ]),
        ])->status(429);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    protected function throttleKey(Request $request): string
    {
        return Str::transliterate(Str::lower($request->string('email')).'|'.$request->ip());
    }
}
