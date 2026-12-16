<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Add browser security headers to every application response.
     *
     * The current Blade views contain inline scripts and styles, so the CSP
     * allows those while restricting resources to this site and the font hosts
     * already used by the layouts.
     */
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        $response->headers->set(
            'Content-Security-Policy',
            "default-src 'self'; " .
                "base-uri 'self'; " .
                "form-action 'self'; " .
                "frame-ancestors 'none'; " .
                "object-src 'none'; " .
                "script-src 'self' 'unsafe-inline'; " .
                "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; " .
                "font-src 'self' data: https://fonts.gstatic.com; " .
                "img-src 'self' data: blob:; " .
                "connect-src 'self'; " .
                "frame-src 'none'"
        );
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Cross-Origin-Resource-Policy', 'same-origin');

        return $response;
    }
}
