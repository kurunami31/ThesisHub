<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Exposes the persisted colour theme to every web view.
 *
 * The browser also mirrors the choice in localStorage, but a cookie is the
 * only preference the server can read before the first byte of HTML. Sharing
 * it lets the inline bootstrap script paint the correct theme on first load,
 * even when localStorage is unavailable (private mode, strict privacy modes).
 */
class ShareThemePreference
{
    public function handle(Request $request, Closure $next): Response
    {
        $theme = $request->cookie('thesishub_theme');

        if (in_array($theme, ['light', 'dark'], true)) {
            View::share('themePreference', $theme);
        }

        return $next($request);
    }
}
