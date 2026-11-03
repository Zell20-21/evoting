<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureSuperAdmin
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            if ($request->expectsJson()) {
                abort(401, 'Unauthenticated.');
            }

            return redirect()->guest(route('admin.login'))
                ->with('error', 'Sesi telah berakhir atau Anda belum login. Silakan masuk terlebih dahulu.');
        }

        $user = $request->user();
        $isSuperAdmin = method_exists($user, 'isSuperAdmin')
            ? $user->isSuperAdmin()
            : ($user->role === 'super_admin');

        if (! $isSuperAdmin) {
            abort(403, 'Akses terbatas untuk Super Admin.');
        }

        return $next($request);
    }
}
