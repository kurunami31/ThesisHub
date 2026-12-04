<?php

namespace App\Policies;

use App\Models\CapstoneGroup;
use App\Models\User;

class CapstoneGroupPolicy
{
    public function view(User $user, CapstoneGroup $group): bool
    {
        if ($user->isChair()) {
            return true;
        }

        if ($user->isAdviser()) {
            return $group->adviser_id === $user->facultyProfile?->id;
        }

        $studentId = $user->studentProfile?->id;

        if ($studentId === null) {
            return false;
        }

        return $group->leader_student_id === $studentId
            || $group->members()->where('student_profile_id', $studentId)->exists();
    }

    /**
     * Only the chair assigns advisers. An adviser may decline work in person,
     * but cannot move a group onto their own roster through the system.
     */
    public function assignAdviser(User $user): bool
    {
        return $user->isChair();
    }
}
