<?php

namespace App\Enums;

/**
 * What kind of account a person holds.
 *
 * Three values, because that is the granularity the institution actually
 * uses: a student, a member of faculty, an administrator. What a faculty
 * member is allowed to *do* is a different question answered by
 * FacultyRoleName — the same person may advise two groups, chair a panel and
 * coordinate a program at the same time.
 *
 * `users.role` (the old column) is deprecated but still present. Every
 * translation from it happens in fromLegacyRole() so the mapping cannot drift
 * between the migration, the seeder and the model hook.
 */
enum AccountType: string
{
    case Student = 'student';
    case Faculty = 'faculty';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Student => 'Student',
            self::Faculty => 'Faculty',
            self::Admin => 'Administrator',
        };
    }

    /**
     * Map the deprecated role column onto the new vocabulary.
     *
     * student → student, admin → admin, adviser and chair → faculty. A null
     * or unknown value falls back to student, which is the database default
     * for both columns.
     */
    public static function fromLegacyRole(Role|string|null $role): self
    {
        $role = $role instanceof Role ? $role : Role::tryFrom((string) $role);

        return match ($role) {
            Role::Admin => self::Admin,
            Role::Chair, Role::Adviser => self::Faculty,
            default => self::Student,
        };
    }

    /**
     * Badge modifier used in lists, so "faculty" looks the same everywhere.
     */
    public function tone(): string
    {
        return match ($this) {
            self::Student => 'neutral',
            self::Faculty => 'info',
            self::Admin => 'success',
        };
    }
}
