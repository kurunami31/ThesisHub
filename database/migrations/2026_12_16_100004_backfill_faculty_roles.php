<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Translate the one-role world into the new one.
 *
 * What this does:
 *   - gives every existing adviser an `adviser` grant, unscoped (all programs,
 *     all terms) so the adviser queue they see today does not change;
 *   - gives the chair a `program_head` grant, also unscoped — there is one
 *     department and one head, which is exactly what the old role meant;
 *   - gives the chair `coordinator` as well, but only when no coordinator
 *     exists yet, which is the rule the task asked for;
 *   - creates a faculty profile for the chair, who never had one, because a
 *     role has to attach to a profile;
 *   - records a default `degree_field` so the new eligibility check does not
 *     reject every existing adviser on its first day.
 *
 * Every grant writes an audit row with a null actor: nobody clicked anything,
 * this was a migration, and the log should say so rather than attribute it to
 * whoever happened to run the command.
 */
return new class extends Migration
{
    /**
     * The degree an existing CCS faculty member is assumed to hold until an
     * administrator corrects the record. Matches the BSIT program the demo is
     * built around; the keyword list in config/thesishub.php accepts it for
     * all three programs.
     */
    private const DEFAULT_DEGREE_FIELD = 'Information Technology';

    public function up(): void
    {
        $now = now();

        // 1. Degrees first: the eligibility check reads degree_field, and a
        //    null there would make every existing adviser ineligible.
        DB::table('faculty_profiles')
            ->whereNull('degree_field')
            ->update([
                'degree_field' => self::DEFAULT_DEGREE_FIELD,
                'updated_at' => $now,
            ]);

        $departmentId = DB::table('departments')->orderBy('id')->value('id');

        // 2. Chairs.
        foreach (DB::table('users')->where('role', 'chair')->get() as $chair) {
            $profileId = DB::table('faculty_profiles')
                ->where('user_id', $chair->id)
                ->value('id');

            if ($profileId === null) {
                if ($departmentId === null) {
                    continue;
                }

                $profileId = DB::table('faculty_profiles')->insertGetId([
                    'user_id' => $chair->id,
                    'department_id' => $departmentId,
                    'employee_number' => 'EMP-CH-'.$chair->id,
                    'academic_rank' => 'Department Chair',
                    'max_advisees' => 20,
                    'degree_field' => self::DEFAULT_DEGREE_FIELD,
                    'availability_status' => 'available',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $this->grant((int) $profileId, 'program_head', null, null, $now);

            $hasCoordinator = DB::table('faculty_roles')
                ->where('role', 'coordinator')
                ->whereNull('revoked_at')
                ->whereNull('program_id')
                ->exists();

            if (! $hasCoordinator) {
                $this->grant((int) $profileId, 'coordinator', null, null, $now);
            }
        }

        // 3. Advisers.
        foreach (DB::table('users')->where('role', 'adviser')->get() as $adviser) {
            $profileId = DB::table('faculty_profiles')
                ->where('user_id', $adviser->id)
                ->value('id');

            if ($profileId === null) {
                if ($departmentId === null) {
                    continue;
                }

                $profileId = DB::table('faculty_profiles')->insertGetId([
                    'user_id' => $adviser->id,
                    'department_id' => $departmentId,
                    'employee_number' => 'EMP-AD-'.$adviser->id,
                    'academic_rank' => null,
                    'max_advisees' => 5,
                    'degree_field' => self::DEFAULT_DEGREE_FIELD,
                    'availability_status' => 'available',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $this->grant((int) $profileId, 'adviser', null, null, $now);
        }
    }

    public function down(): void
    {
        // Only the grants this migration made. Anything assigned by an
        // administrator has an actor and is left alone.
        DB::table('faculty_roles')
            ->whereIn('role', ['program_head', 'coordinator', 'adviser'])
            ->whereNull('assigned_by')
            ->delete();

        // Profiles invented here are recognisable by their employee number.
        // Deleting them can fail if a group was assigned to the chair in the
        // meantime, which is the correct outcome: that data is real now.
        DB::table('faculty_profiles')
            ->where(function ($query): void {
                $query->where('employee_number', 'like', 'EMP-CH-%')
                    ->orWhere('employee_number', 'like', 'EMP-AD-%');
            })
            ->delete();
    }

    /**
     * Insert one grant unless an identical active one already exists, and log
     * it. Kept as a method so the chair and adviser loops cannot drift apart.
     */
    private function grant(int $profileId, string $role, ?int $programId, ?int $termId, \Illuminate\Support\Carbon $now): void
    {
        $exists = DB::table('faculty_roles')
            ->where('faculty_profile_id', $profileId)
            ->where('role', $role)
            ->whereNull('revoked_at')
            ->when(
                $programId === null,
                fn ($query) => $query->whereNull('program_id'),
                fn ($query) => $query->where('program_id', $programId),
            )
            ->when(
                $termId === null,
                fn ($query) => $query->whereNull('academic_term_id'),
                fn ($query) => $query->where('academic_term_id', $termId),
            )
            ->exists();

        if ($exists) {
            return;
        }

        $id = DB::table('faculty_roles')->insertGetId([
            'faculty_profile_id' => $profileId,
            'role' => $role,
            'program_id' => $programId,
            'academic_term_id' => $termId,
            'assigned_by' => null,
            'assigned_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('audit_logs')->insert([
            'user_id' => null,
            'action' => 'faculty_role.assigned',
            'entity_type' => 'faculty_role',
            'entity_id' => $id,
            'old_values' => null,
            'new_values' => json_encode([
                'faculty_profile_id' => $profileId,
                'role' => $role,
                'program_id' => $programId,
                'academic_term_id' => $termId,
                'source' => 'migration:2026_12_16_100004',
            ]),
            'ip_address' => null,
            'created_at' => $now,
        ]);
    }
};
