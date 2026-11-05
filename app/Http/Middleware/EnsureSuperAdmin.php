<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSuperAdmin
{
    /**
     * Handle an incoming request.
     *
     * Uniform 404 policy: guests, regular users, and arbitrary roles all get
     * the exact same 404 as a nonexistent URL, so no visitor can distinguish
     * the admin area from a random path (HTML or JSON).
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isSuperAdmin()) {
            abort(404);
        }

        return $next($request);
    }
}
