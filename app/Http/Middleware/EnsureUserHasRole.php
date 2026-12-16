<?php

namespace App\Http\Middleware;

use App\Enums\FacultyRoleName;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gate for route groups.
 *
 * Authentication answers "who are you"; this answers "may you be here". It is
 * registered as the `role` alias, so a route group reads as
 * `->middleware('role:chair')` and the rule is visible in the route file
 * rather than buried in a controller.
 *
 * Tokens resolve to three different ideas, on purpose:
 *
 *   student | faculty | admin   the kind of account
 *   chair | adviser             the old single role, kept so existing routes
 *                               keep working (chair means program_head)
 *   coordinator, panel_chair,   one specific faculty job
 *   panel_member, program_head,
 *   admin_employee
 *
 * Passing several tokens is an OR: `role:chair,coordinator` lets either in.
 */
class EnsureUserHasRole
{
    /**
     * @var array<string, callable(\App\Models\User): bool>
     */
    private const ACCOUNT_CHECKS = [
        'student' => 'isStudent',
        'faculty' => 'isFaculty',
        'admin' => 'isAdmin',
    ];

    /**
     * Legacy tokens and the faculty grant they now mean.
     *
     * `adviser` deliberately does not mean "any faculty member": the adviser
     * queue belongs to people who actually advise, and a coordinator who
     * cannot see a student's work should not inherit it by holding a faculty
     * account.
     *
     * @var array<string, string>
     */
    private const FACULTY_ALIASES = [
        'chair' => 'program_head',
        'adviser' => 'adviser',
    ];

    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null) {
            return redirect()->route('login');
        }

        foreach ($roles as $role) {
            if ($this->allows($user, $role)) {
                return $next($request);
            }
        }

        abort(403, 'Your account does not have access to this area.');
    }

    private function allows(\App\Models\User $user, string $token): bool
    {
        if (isset(self::ACCOUNT_CHECKS[$token])) {
            return $user->{self::ACCOUNT_CHECKS[$token]}();
        }

        // Keep `/chair` working for the department head without granting it to
        // every faculty member. The chair is a program_head grant plus the
        // legacy column, which is exactly what isChair() reports.
        if ($token === 'chair') {
            return $user->isChair();
        }

        if ($token === 'adviser') {
            return $user->isAdviser();
        }

        $role = FacultyRoleName::tryFrom($token);

        if ($role instanceof FacultyRoleName) {
            return $user->hasFacultyRole($role);
        }

        // Unrecognised token: deny rather than silently allowing. A typo in a
        // route file should lock the door, not open it.
        return false;
    }
}
