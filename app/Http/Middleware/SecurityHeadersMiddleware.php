<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeadersMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        /*
         * CSP — restrict to self. Inline styles/scripts are permitted as a
         * transitional measure (S-03: 34 inline styles remain in the page
         * content; remove them, then drop 'unsafe-inline' from style-src).
         */
        $response->headers->set(
            'Content-Security-Policy',
            implode('; ', [
                "default-src 'self'",
                "script-src 'self' 'unsafe-inline'",
                "style-src 'self' 'unsafe-inline'",
                "img-src 'self' data:",
                "connect-src 'self'",
                "font-src 'self'",
                "frame-src 'none'",
                "object-src 'none'",
                "base-uri 'self'",
                "form-action 'self'",
            ])
        );

        /* X-Frame-Options — prevent framing (clickjacking protection) */
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');

        /* X-Content-Type-Options — prevent MIME-type sniffing */
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        /* Referrer-Policy — limit origin leakage */
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        /* HSTS — browsers honor only over HTTPS; production TLS remains an external gate (S-04) */
        $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains; preload');

        return $response;
    }
}
