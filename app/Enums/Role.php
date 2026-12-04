<?php

namespace App\Enums;

/**
 * The four kinds of account in the system.
 *
 * A backed enum instead of raw strings means a typo like 'admn' fails at
 * parse time rather than silently granting nothing at runtime.
 */
enum Role: string
{
    case Student = 'student';
    case Adviser = 'adviser';
    case Chair = 'chair';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Student => 'Student',
            self::Adviser => 'Adviser',
            self::Chair => 'Department Chair',
            self::Admin => 'System Administrator',
        };
    }

    /**
     * Only the chair may assign advisers, approve proposals, or read
     * department-wide reports.
     */
    public function canOverseeDepartment(): bool
    {
        return $this === self::Chair;
    }

    public function canReviewProposals(): bool
    {
        return $this === self::Chair || $this === self::Adviser;
    }

    /**
     * Only admins can manage users, terms, reference data, and audit.
     */
    public function canAdministerSystem(): bool
    {
        return $this === self::Admin;
    }
}
