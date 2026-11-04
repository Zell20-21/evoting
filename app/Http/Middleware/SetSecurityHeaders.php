<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetSecurityHeaders
{
    /**
     * Add baseline hardening headers to every response.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        return $this->addHeaders($next($request));
    }

    protected function addHeaders(Response $response): Response
    {
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()');

        // ponytail: full CSP skipped because pages load external assets
        // (fonts.googleapis.com, unpkg.com, tile.openstreetmap.org) and inline Blade scripts.
        // Add Content-Security-Policy with an explicit host allow-list once assets are self-hosted.
        return $response;
    }
}
