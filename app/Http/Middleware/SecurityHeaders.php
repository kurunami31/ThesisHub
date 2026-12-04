<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Security headers for all responses.
 *
 * The CSP is deliberately strict: scripts and styles only from self and the
 * Vite dev server (in local), images/fonts from self and data: URIs.
 * Inline scripts/styles are blocked; the application uses no inline code.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $isLocal = app()->environment('local');

        // Content Security Policy
        $csp = [
            "default-src 'self'",
            "script-src 'self'".($isLocal ? ' http://127.0.0.1:5173' : ''),
            "style-src 'self'".($isLocal ? ' http://127.0.0.1:5173' : ''),
            "img-src 'self' data:",
            "font-src 'self' data:",
            "connect-src 'self'".($isLocal ? ' http://127.0.0.1:5173 ws://127.0.0.1:5173' : ''),
            "frame-ancestors 'none'",
            "base-uri 'self'",
            "form-action 'self'",
        ];

        // In production, upgrade to HSTS and add reporting
        if (! $isLocal) {
            $csp[] = 'upgrade-insecure-requests';
        }

        $response->headers->set('Content-Security-Policy', implode('; ', $csp));

        // Prevent clickjacking
        $response->headers->set('X-Frame-Options', 'DENY');

        // Prevent MIME type sniffing
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        // Referrer policy
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        // Permissions policy (feature policy)
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');

        // HSTS in production (1 year, include subdomains, preload-ready)
        if (! $isLocal && $request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains; preload');
        }

        // Cross-Origin policies
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        $response->headers->set('Cross-Origin-Resource-Policy', 'same-origin');
        $response->headers->set('Cross-Origin-Embedder-Policy', 'require-corp');

        // Remove server header
        $response->headers->remove('Server');

        return $response;
    }
}
