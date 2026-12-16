<?php

namespace App\Exceptions;

use App\Enums\FacultyRoleName;
use App\Models\FacultyProfile;
use App\Models\Program;
use App\Models\User;
use RuntimeException;

/**
 * Thrown when a faculty member's recorded degree does not match the program
 * the role is scoped to.
 *
 * The message is written for the administrator reading it on screen: it names
 * the person, the role, the program and what the program expects, because
 * "ineligible" on its own is not something anybody can act on.
 */
class IneligibleFacultyRoleException extends RuntimeException
{
    public static function forDegree(
        FacultyProfile $profile,
        FacultyRoleName $role,
        Program $program,
        string $reason,
    ): self {
        $name = User::whereKey($profile->user_id)->value('name')
            ?? ('Faculty profile #'.$profile->id);

        return new self(sprintf(
            '%s cannot be assigned as %s for %s: %s',
            $name,
            $role->label(),
            $program->code,
            $reason,
        ));
    }

    public static function overrideRequiresAdmin(FacultyRoleName $role): self
    {
        return new self(sprintf(
            'A degree-eligibility override for the %s role may only be granted by an administrator.',
            $role->label(),
        ));
    }

    public static function overrideRequiresReason(): self
    {
        return new self('An override needs a written reason so the audit trail explains it.');
    }
}
