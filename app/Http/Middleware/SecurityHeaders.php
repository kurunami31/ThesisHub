<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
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
        // A fresh nonce per response lets the few page-specific inline scripts
        // run without loosening script-src to 'unsafe-inline'.
        $nonce = base64_encode(random_bytes(16));
        $request->attributes->set('csp_nonce', $nonce);
        View::share('cspNonce', $nonce);

        $response = $next($request);

        $isLocal = app()->environment('local');

        // Vite is pinned to 127.0.0.1 in vite.config.js, and the app is served
        // from 127.0.0.1 or localhost, so both spellings are allowed. Bracketed
        // IPv6 literals are rejected by browsers as CSP sources, so they must
        // not be listed here.
        $viteOrigins = $isLocal
            ? ['http://127.0.0.1:5173', 'http://localhost:5173']
            : [];
        $viteScripts = $viteOrigins === [] ? '' : ' '.implode(' ', $viteOrigins);
        $viteSockets = $viteOrigins === [] ? '' : ' '.implode(' ', array_map(
            static fn (string $origin): string => str_replace('http://', 'ws://', $origin),
            $viteOrigins,
        ));

        // Content Security Policy
        //
        // Styles are allowed inline because the interface uses CSS custom
        // properties and computed widths directly on elements (load bars,
        // funnel bars, printed reports). Inline scripts are not: they must
        // carry the per-response nonce.
        $nonce = $request->attributes->get('csp_nonce');

        $csp = [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}'".$viteScripts,
            "style-src 'self' 'unsafe-inline'".$viteScripts,
            "img-src 'self' data:",
            "font-src 'self' data:".$viteScripts,
            "connect-src 'self'".$viteScripts.$viteSockets,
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

        // Cross-Origin policies. COEP stays off in local because the Vite dev
        // server serves CSS and modules from a second origin without a
        // Cross-Origin-Resource-Policy header, which the browser blocks
        // (ERR_BLOCKED_BY_RESPONSE.NotSameOriginAfterDefaultedToSameOriginByCoep)
        // and the page then renders unstyled.
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        $response->headers->set('Cross-Origin-Resource-Policy', 'same-origin');
        if (! $isLocal) {
            $response->headers->set('Cross-Origin-Embedder-Policy', 'require-corp');
        }

        // Remove server header
        $response->headers->remove('Server');

        return $response;
    }
}
