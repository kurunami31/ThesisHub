<?php

namespace App\Policies;

use App\Models\FacultyProfile;
use App\Models\User;

/**
 * Editing the faculty record itself (degree, rank, department, capacity) and
 * the availability flag the program head's status page updates.
 *
 * Separate from FacultyRolePolicy because the two answer different questions:
 * "may this person edit the record" versus "may this person grant a job".
 * Phase 2's admin forms use this; the program head's status page does not.
 */
class FacultyProfilePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isChair();
    }

    public function view(User $user, FacultyProfile $profile): bool
    {
        if ($user->isAdmin() || $user->isChair()) {
            return true;
        }

        return $profile->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, FacultyProfile $profile): bool
    {
        return $user->isAdmin();
    }

    /**
     * A person may update their own availability; a program head or an
     * administrator may update anybody's. That is what makes the status page
     * useful during term planning without handing out role assignment.
     */
    public function updateAvailability(User $user, FacultyProfile $profile): bool
    {
        if ($user->isAdmin() || $user->isChair()) {
            return true;
        }

        return $profile->user_id === $user->id;
    }

    public function delete(User $user, FacultyProfile $profile): bool
    {
        // Faculty records are retired, not deleted: their assignments and
        // review history point at them.
        return false;
    }
}
