<?php

namespace App\Services\Faculty;

use App\Enums\FacultyRoleName;
use App\Exceptions\IneligibleFacultyRoleException;
use App\Models\AcademicTerm;
use App\Models\FacultyProfile;
use App\Models\FacultyRole;
use App\Models\Program;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Grants and revokes faculty jobs, with the eligibility rule in one place.
 *
 * Every write goes through here rather than touching the table directly, so
 * three things cannot be forgotten at a call site:
 *
 *   1. the degree check (unless an administrator overrides it, in writing);
 *   2. the audit row, carrying actor, scope and the reason;
 *   3. the rule that a revoked grant stays visible instead of disappearing.
 *
 * That last one matters for the same reason the proposal history matters: a
 * question like "who was panel chair when this was rejected" is only
 * answerable if the answer was never deleted.
 */
class FacultyRoleService
{
    public function __construct(
        private DegreeEligibility $eligibility,
        private AuditLogger $audit,
    ) {}

    /**
     * @throws IneligibleFacultyRoleException
     */
    public function assign(
        FacultyProfile $profile,
        FacultyRoleName $role,
        ?Program $program = null,
        ?AcademicTerm $term = null,
        ?User $actor = null,
        ?string $overrideReason = null,
    ): FacultyRole {
        $reason = $this->eligibility->reasonAgainst($profile, $role, $program);

        if ($reason !== null) {
            $this->authoriseOverride($role, $actor, $overrideReason, $reason);
        }

        return DB::transaction(function () use ($profile, $role, $program, $term, $actor, $reason, $overrideReason) {
            // Re-activating a previously revoked grant at the same scope is
            // the honest record: the person held the job, stopped, and holds
            // it again. The unique key only covers active rows, so updating
            // the old row is possible and keeps the history in one place.
            $existing = FacultyRole::query()
                ->where('faculty_profile_id', $profile->id)
                ->where('role', $role->value)
                ->where(fn ($query) => $program === null
                    ? $query->whereNull('program_id')
                    : $query->where('program_id', $program->id))
                ->where(fn ($query) => $term === null
                    ? $query->whereNull('academic_term_id')
                    : $query->where('academic_term_id', $term->id))
                ->whereNotNull('revoked_at')
                ->latest('id')
                ->first();

            $attributes = [
                'assigned_by' => $actor?->id ?? auth()->id(),
                'assigned_at' => now(),
                'revoked_at' => null,
                'revoked_by' => null,
                'revocation_reason' => null,
            ];

            if ($existing !== null) {
                $existing->fill($attributes)->save();
                $grant = $existing;
            } else {
                $grant = FacultyRole::create([
                    'faculty_profile_id' => $profile->id,
                    'role' => $role->value,
                    'program_id' => $program?->id,
                    'academic_term_id' => $term?->id,
                    ...$attributes,
                ]);
            }

            $this->audit->record(
                action: 'faculty_role.assigned',
                entityType: 'faculty_role',
                entityId: $grant->id,
                new: [
                    'faculty_profile_id' => $profile->id,
                    'role' => $role->value,
                    'program_id' => $program?->id,
                    'academic_term_id' => $term?->id,
                    'eligibility_warning' => $reason,
                    'override_reason' => $overrideReason,
                ],
                userId: $actor?->id,
            );

            return $grant;
        });
    }

    public function revoke(
        FacultyRole $grant,
        ?User $actor = null,
        ?string $reason = null,
    ): FacultyRole {
        if ($grant->revoked_at !== null) {
            return $grant;
        }

        $grant->forceFill([
            'revoked_at' => now(),
            'revoked_by' => $actor?->id ?? auth()->id(),
            'revocation_reason' => $reason,
        ])->save();

        $this->audit->record(
            action: 'faculty_role.revoked',
            entityType: 'faculty_role',
            entityId: $grant->id,
            old: [
                'role' => $grant->role->value,
                'program_id' => $grant->program_id,
                'academic_term_id' => $grant->academic_term_id,
            ],
            new: ['revocation_reason' => $reason],
            userId: $actor?->id,
        );

        return $grant;
    }

    /**
     * @throws IneligibleFacultyRoleException
     */
    private function authoriseOverride(
        FacultyRoleName $role,
        ?User $actor,
        ?string $overrideReason,
        string $reason,
    ): void {
        if ($actor === null || ! $actor->isAdmin()) {
            throw IneligibleFacultyRoleException::overrideRequiresAdmin($role);
        }

        if ($overrideReason === null || trim($overrideReason) === '') {
            throw IneligibleFacultyRoleException::overrideRequiresReason();
        }

        // Deliberately no return value: the caller still records $reason in
        // the audit row even though the write is allowed, so a future reviewer
        // sees exactly what policy was set aside and why.
        unset($reason);
    }
}
