<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/**
 * Persists the visitor's colour theme in a first-party cookie.
 *
 * This is deliberately a PHP cookie rather than a hand-written
 * `document.cookie` call: it is signed/encrypted by the framework, scoped to
 * the whole site, and readable by the server on the next request so the theme
 * can be applied before the page paints. One year is long enough that the
 * choice survives a semester without becoming a tracking identifier.
 */
class ThemePreferenceController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'theme' => ['required', 'string', 'in:light,dark'],
        ]);

        Cookie::queue('thesishub_theme', $data['theme'], 60 * 24 * 365);

        return response()->json(['theme' => $data['theme']]);
    }
}
