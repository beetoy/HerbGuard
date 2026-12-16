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
     * Inline scripts must carry the per-response nonce set here. Styles retain
     * their existing policy until they can be migrated to stylesheets.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = base64_encode(random_bytes(16));
        $request->attributes->set('csp_nonce', $nonce);

        /** @var Response $response */
        $response = $next($request);

        $response->headers->set(
            'Content-Security-Policy',
            "default-src 'self'; " .
                "base-uri 'self'; " .
                "form-action 'self'; " .
                "frame-ancestors 'none'; " .
                "object-src 'none'; " .
                "script-src 'self' 'nonce-{$nonce}'; " .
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
