<?php

namespace App\Policies;

use App\Enums\FacultyRoleName;
use App\Models\FacultyProfile;
use App\Models\FacultyRole;
use App\Models\User;

/**
 * Who may grant and revoke faculty jobs.
 *
 * Assignment is an administrator's job: it changes what a person can see and
 * decide across the department, and the task deliberately keeps it out of the
 * program head's hands so the two duties cannot quietly merge.
 *
 * Reading is wider. A program head needs to see what their faculty hold, and
 * a faculty member may always see their own record.
 */
class FacultyRolePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isChair();
    }

    public function view(User $user, FacultyRole $role): bool
    {
        if ($user->isAdmin() || $user->isChair()) {
            return true;
        }

        return FacultyProfile::whereKey($role->faculty_profile_id)->value('user_id') === $user->id;
    }

    /**
     * Granting a role always goes through FacultyRoleService, which repeats
     * the degree check. This gate answers only "is this person allowed to
     * make that kind of change at all".
     */
    public function assign(User $user): bool
    {
        return $user->isAdmin();
    }

    public function revoke(User $user, FacultyRole $role): bool
    {
        return $user->isAdmin();
    }

    public function viewStatusBoard(User $user): bool
    {
        return $user->isAdmin()
            || $user->hasFacultyRole(FacultyRoleName::ProgramHead)
            || $user->hasFacultyRole(FacultyRoleName::Coordinator);
    }
}
