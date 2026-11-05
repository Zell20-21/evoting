<?php

use App\Http\Middleware\EnsureSuperAdmin;
use App\Http\Middleware\SetSecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Only trust proxies explicitly declared via TRUSTED_PROXIES (CSV IPs or "*").
        // Trusting every proxy lets attackers spoof X-Forwarded-For and bypass rate limits.
        $middleware->trustProxies(at: env('TRUSTED_PROXIES'));

        $middleware->append(SetSecurityHeaders::class);

        $middleware->alias([
            'superadmin' => EnsureSuperAdmin::class,
        ]);

        // Uniform 404 policy: any future "auth"-guarded route fails closed with a
        // plain 404 instead of a redirect proving the admin area exists.
        $middleware->redirectGuestsTo(fn () => abort(404));
        $middleware->redirectUsersTo(fn () => route('admin.dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
