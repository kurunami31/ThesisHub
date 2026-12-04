<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Role gate for route groups.
 *
 * Authentication answers "who are you"; this answers "may you be here". It is
 * registered as the `role` alias, so a route group reads as
 * `->middleware('role:chair')` and the rule is visible in the route file
 * rather than buried in a controller.
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null) {
            return redirect()->route('login');
        }

        if (! in_array($user->role->value, $roles, true)) {
            abort(403, 'Your account does not have access to this area.');
        }

        return $next($request);
    }
}
