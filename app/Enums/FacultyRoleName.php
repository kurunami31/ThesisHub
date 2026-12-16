<?php

namespace App\Enums;

/**
 * The jobs a faculty member can hold, all at once if the department needs it.
 *
 * These are grants, not a rank: a row in `faculty_roles` says "this person may
 * act as a panel chair for BSIT in the first semester of 2026-2027". A role
 * with a null program or term applies to every program or every term, which
 * is how the existing chair (one department head) keeps working unchanged.
 */
enum FacultyRoleName: string
{
    case Adviser = 'adviser';
    case PanelMember = 'panel_member';
    case PanelChair = 'panel_chair';
    case ProgramHead = 'program_head';
    case Coordinator = 'coordinator';
    case AdminEmployee = 'admin_employee';

    public function label(): string
    {
        return match ($this) {
            self::Adviser => 'Adviser',
            self::PanelMember => 'Panel member',
            self::PanelChair => 'Panel chair',
            self::ProgramHead => 'Program head',
            self::Coordinator => 'Coordinator',
            self::AdminEmployee => 'Administrative staff',
        };
    }

    /**
     * Short badge modifier. Existing badge classes only — no new colours.
     */
    public function tone(): string
    {
        return match ($this) {
            self::Adviser => 'info',
            self::PanelMember => 'neutral',
            self::PanelChair => 'warning',
            self::ProgramHead => 'success',
            self::Coordinator => 'info',
            self::AdminEmployee => 'plain',
        };
    }

    /**
     * A degree is only demanded where the job actually rests on subject
     * expertise. Administrative staff are exempt, which is why the check reads
     * from configuration instead of hard-coding the list here.
     */
    public function requiresDegree(): bool
    {
        return in_array(
            $this->value,
            config('thesishub.faculty.roles_requiring_degree', []),
            true,
        );
    }

    /**
     * @return array<int, self>
     */
    public static function requiringDegree(): array
    {
        return array_values(array_filter(
            self::cases(),
            fn (self $role): bool => $role->requiresDegree(),
        ));
    }
}
