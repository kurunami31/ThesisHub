<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Demo accounts.
 *
 * One chair, eight advisers, four specialised faculty accounts, two admins,
 * and enough students to give every archived title a distinct leader. Every
 * account uses the password "password" — acceptable for a local demo, and
 * stated plainly in the README so nobody mistakes it for a production
 * default.
 *
 * The four extra faculty accounts exist so every job in `faculty_roles` can
 * be demonstrated without editing the database by hand:
 *
 *   coordinator@  coordinator + adviser
 *   panel1@       panel member
 *   panel2@       panel chair + panel member
 *   staff@        administrative staff (exempt from the degree check)
 *
 * Adviser capacities are deliberately uneven. Dr. Villaflor is capped at 3 so
 * that the capacity check and the rollback demonstration have a real target;
 * a uniform capacity of 5 would make "the adviser is full" impossible to show
 * without inventing data on stage.
 *
 * Two admins exist so the "last active admin" protection is testable.
 *
 * The seeder is safe to re-run: users, profiles, specializations and role
 * grants are all upserts. It writes both `role` (deprecated) and
 * `account_type` because reports and older queries still read the former.
 */
class UserSeeder extends Seeder
{
    private const PASSWORD = 'password';

    /**
     * The field assumed for existing CCS faculty until an administrator
     * corrects the record. Matches the migration that backfilled it, so a
     * freshly seeded database and the demo database make the same claim.
     */
    private const DEFAULT_DEGREE_FIELD = 'Information Technology';

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('Refusing to seed demo accounts while APP_ENV=production.');

            return;
        }

        $passwordHash = Hash::make(self::PASSWORD);
        $departmentId = DB::table('departments')->where('code', 'CCS')->value('id');

        $programIds = DB::table('programs')->pluck('id', 'code');
        $specializationIds = DB::table('specializations')->pluck('id', 'name');

        // -------------------------------------------------------------
        // Admins (seeded first so the role enum already accepts 'admin')
        // -------------------------------------------------------------
        foreach ([
            ['System Administrator', 'admin@thesishub.test'],
            ['Backup Administrator', 'admin2@thesishub.test'],
        ] as [$name, $email]) {
            $this->upsertUser([
                'name' => $name,
                'email' => $email,
                'role' => 'admin',
                'account_type' => 'admin',
            ], $passwordHash);
        }

        // -------------------------------------------------------------
        // Specialised faculty accounts
        //
        // Seeded before the chair so the "chair also coordinates only when
        // nobody else does" rule sees a coordinator already in place.
        // -------------------------------------------------------------
        $specialists = [
            [
                'name' => 'Prof. Corazon Dizon',
                'email' => 'coordinator@thesishub.test',
                'employee' => 'EMP-2001',
                'rank' => 'Associate Professor',
                'capacity' => 4,
                'degree' => 'Master of Science in Information Technology',
                'roles' => ['coordinator', 'adviser'],
                'specs' => ['Information Management', 'Data Science & Analytics'],
            ],
            [
                'name' => 'Dr. Paolo Enriquez',
                'email' => 'panel1@thesishub.test',
                'employee' => 'EMP-2002',
                'rank' => 'Assistant Professor',
                'capacity' => 5,
                'degree' => 'Doctor of Philosophy in Computer Science',
                'roles' => ['panel_member'],
                'specs' => ['Networks & Cybersecurity'],
            ],
            [
                'name' => 'Dr. Rosario Mendez',
                'email' => 'panel2@thesishub.test',
                'employee' => 'EMP-2003',
                'rank' => 'Professor',
                'capacity' => 5,
                'degree' => 'Doctor of Information Technology',
                'roles' => ['panel_chair', 'panel_member'],
                'specs' => ['Data Science & Analytics', 'Information Management'],
            ],
            [
                'name' => 'Liza Domingo',
                'email' => 'staff@thesishub.test',
                'employee' => 'EMP-2004',
                'rank' => 'Administrative Officer',
                // Administrative staff do not advise; the schema still
                // requires a capacity between 1 and 20, so 1 is the honest
                // minimum rather than a special case in the check.
                'capacity' => 1,
                'degree' => 'Bachelor of Science in Information Systems',
                'roles' => ['admin_employee'],
                'specs' => [],
            ],
        ];

        foreach ($specialists as $specialist) {
            $userId = $this->upsertUser([
                'name' => $specialist['name'],
                'email' => $specialist['email'],
                'role' => 'adviser',
                'account_type' => 'faculty',
            ], $passwordHash);

            $facultyId = $this->upsertFacultyProfile($userId, $departmentId, $specialist);

            $this->syncSpecializations($facultyId, $specialist['specs'], $specializationIds);

            foreach ($specialist['roles'] as $role) {
                $this->grant($facultyId, $role);
            }
        }

        // -------------------------------------------------------------
        // Chair
        // -------------------------------------------------------------
        $chairId = $this->upsertUser([
            'name' => 'Maria Elena Santos',
            'email' => 'chair@thesishub.test',
            'role' => 'chair',
            'account_type' => 'faculty',
        ], $passwordHash);

        $chairProfileId = $this->upsertFacultyProfile($chairId, $departmentId, [
            'employee' => 'EMP-1000',
            'rank' => 'Department Chair',
            'capacity' => 20,
            'degree' => 'Doctor of Information Technology',
        ]);

        $this->grant($chairProfileId, 'program_head');

        // The chair coordinates only when no other coordinator exists. On the
        // demo database the migration already granted it (there was nobody
        // else); on a fresh database coordinator@ above comes first and this
        // is skipped.
        if (! $this->hasCoordinator()) {
            $this->grant($chairProfileId, 'coordinator');
        }

        // -------------------------------------------------------------
        // Advisers
        // -------------------------------------------------------------
        $advisers = [
            ['Dr. Ramon Villaflor',  'ramon.villaflor@thesishub.test',  'EMP-1001', 'Associate Professor', 3, ['Networks & Cybersecurity', 'Web & Mobile Systems']],
            ['Prof. Liza Bautista',  'liza.bautista@thesishub.test',    'EMP-1002', 'Assistant Professor', 5, ['Data Science & Analytics', 'Information Management']],
            ['Prof. Marco Reyes',    'marco.reyes@thesishub.test',      'EMP-1003', 'Instructor III',      5, ['Web & Mobile Systems', 'Information Management']],
            ['Dr. Cecilia Lim',      'cecilia.lim@thesishub.test',      'EMP-1004', 'Professor',           4, ['Information Management', 'Data Science & Analytics']],
            ['Prof. Andres Dela Cruz', 'andres.delacruz@thesishub.test', 'EMP-1005', 'Instructor II',       5, ['Web & Mobile Systems', 'Networks & Cybersecurity']],
            ['Prof. Teresa Ocampo',  'teresa.ocampo@thesishub.test',    'EMP-1006', 'Assistant Professor', 4, ['Data Science & Analytics', 'Web & Mobile Systems']],
            ['Prof. Benjie Salazar', 'benjie.salazar@thesishub.test',   'EMP-1007', 'Instructor I',        5, ['Networks & Cybersecurity', 'Information Management']],
            ['Dr. Nena Fajardo',     'nena.fajardo@thesishub.test',     'EMP-1008', 'Associate Professor', 5, ['Information Management', 'Web & Mobile Systems']],
        ];

        foreach ($advisers as [$name, $email, $employeeNo, $rank, $maxAdvisees, $specs]) {
            $userId = $this->upsertUser([
                'name' => $name,
                'email' => $email,
                'role' => 'adviser',
                'account_type' => 'faculty',
            ], $passwordHash);

            $facultyId = $this->upsertFacultyProfile($userId, $departmentId, [
                'employee' => $employeeNo,
                'rank' => $rank,
                'capacity' => $maxAdvisees,
                'degree' => self::DEFAULT_DEGREE_FIELD,
            ]);

            $this->syncSpecializations($facultyId, $specs, $specializationIds);

            $this->grant($facultyId, 'adviser');
        }

        // -------------------------------------------------------------
        // Students
        // -------------------------------------------------------------
        $firstNames = [
            'Aaron', 'Bea', 'Carlo', 'Divine', 'Elias', 'Faith', 'Gabriel', 'Hazel',
            'Ivan', 'Jasmine', 'Kier', 'Lorna', 'Miguel', 'Nadine', 'Oliver', 'Patricia',
            'Quennie', 'Rafael', 'Sofia', 'Tristan',
        ];

        $lastNames = [
            'Abad', 'Bautista', 'Cruz', 'Domingo', 'Estrada', 'Flores',
            'Garcia', 'Hernandez', 'Ignacio', 'Javier', 'Lopez', 'Mendoza',
        ];

        $programCodes = array_keys($programIds->all());
        $studentIndex = 0;

        foreach ($firstNames as $firstName) {
            foreach ($lastNames as $lastName) {
                if ($studentIndex >= 160) {
                    break 2;
                }

                $studentIndex++;

                $email = sprintf(
                    'student%03d@thesishub.test',
                    $studentIndex
                );

                $userId = $this->upsertUser([
                    'name' => "{$firstName} {$lastName}",
                    'email' => $email,
                    'role' => 'student',
                    'account_type' => 'student',
                ], $passwordHash);

                if (DB::table('student_profiles')->where('user_id', $userId)->exists()) {
                    continue;
                }

                DB::table('student_profiles')->insert([
                    'user_id' => $userId,
                    'program_id' => $programIds[$programCodes[$studentIndex % count($programCodes)]],
                    'student_number' => sprintf('2021-%04d', $studentIndex),
                    'year_level' => 4,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    /**
     * Create the user if absent, otherwise keep it in step with the demo
     * definition. Updating on re-run matters because `account_type` was added
     * after these accounts existed.
     *
     * @param  array{name: string, email: string, role: string, account_type: string}  $attributes
     */
    private function upsertUser(array $attributes, string $passwordHash): int
    {
        $existing = DB::table('users')->where('email', $attributes['email'])->value('id');

        if ($existing !== null) {
            DB::table('users')->where('id', $existing)->update([
                'name' => $attributes['name'],
                'role' => $attributes['role'],
                'account_type' => $attributes['account_type'],
                'updated_at' => now(),
            ]);

            return (int) $existing;
        }

        return (int) DB::table('users')->insertGetId([
            'name' => $attributes['name'],
            'email' => $attributes['email'],
            'role' => $attributes['role'],
            'account_type' => $attributes['account_type'],
            'password' => $passwordHash,
            'is_active' => true,
            'email_verified_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @param  array{employee: string, rank: string, capacity: int, degree: string}  $definition
     */
    private function upsertFacultyProfile(int $userId, ?int $departmentId, array $definition): int
    {
        $existing = DB::table('faculty_profiles')->where('user_id', $userId)->value('id');

        if ($existing !== null) {
            DB::table('faculty_profiles')->where('id', $existing)->update([
                'department_id' => $departmentId,
                'employee_number' => $definition['employee'],
                'academic_rank' => $definition['rank'],
                'max_advisees' => $definition['capacity'],
                'degree_field' => $definition['degree'],
                'availability_status' => 'available',
                'updated_at' => now(),
            ]);

            return (int) $existing;
        }

        return (int) DB::table('faculty_profiles')->insertGetId([
            'user_id' => $userId,
            'department_id' => $departmentId,
            'employee_number' => $definition['employee'],
            'academic_rank' => $definition['rank'],
            'max_advisees' => $definition['capacity'],
            'degree_field' => $definition['degree'],
            'availability_status' => 'available',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @param  array<int, string>  $specs
     * @param  \Illuminate\Support\Collection<string, int>  $specializationIds
     */
    private function syncSpecializations(int $facultyId, array $specs, $specializationIds): void
    {
        // Proficiency: the first specialization is the primary one (5), the
        // second is a supporting one (3). This is what lets the matching
        // screen say "strongest match" rather than "a match".
        foreach ($specs as $index => $specName) {
            if (! isset($specializationIds[$specName])) {
                continue;
            }

            DB::table('faculty_specializations')->updateOrInsert(
                [
                    'faculty_profile_id' => $facultyId,
                    'specialization_id' => $specializationIds[$specName],
                ],
                [
                    'proficiency' => $index === 0 ? 5 : 3,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }

    /**
     * Insert one unscoped grant unless an identical active one exists, and
     * log it with a null actor: nobody clicked anything, this was a seeder.
     */
    private function grant(int $facultyId, string $role): void
    {
        $exists = DB::table('faculty_roles')
            ->where('faculty_profile_id', $facultyId)
            ->where('role', $role)
            ->whereNull('program_id')
            ->whereNull('academic_term_id')
            ->whereNull('revoked_at')
            ->exists();

        if ($exists) {
            return;
        }

        $id = DB::table('faculty_roles')->insertGetId([
            'faculty_profile_id' => $facultyId,
            'role' => $role,
            'program_id' => null,
            'academic_term_id' => null,
            'assigned_by' => null,
            'assigned_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('audit_logs')->insert([
            'user_id' => null,
            'action' => 'faculty_role.assigned',
            'entity_type' => 'faculty_role',
            'entity_id' => $id,
            'old_values' => null,
            'new_values' => json_encode([
                'faculty_profile_id' => $facultyId,
                'role' => $role,
                'program_id' => null,
                'academic_term_id' => null,
                'source' => 'seeder:UserSeeder',
            ]),
            'ip_address' => null,
            'created_at' => now(),
        ]);
    }

    private function hasCoordinator(): bool
    {
        return DB::table('faculty_roles')
            ->where('role', 'coordinator')
            ->whereNull('revoked_at')
            ->exists();
    }
}
