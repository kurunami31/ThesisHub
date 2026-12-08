<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Demo accounts.
 *
 * One chair, eight advisers, two admins, and enough students to give every
 * archived title a distinct leader. Every account uses the password
 * "password" — acceptable for a local demo, and stated plainly in the
 * README so nobody mistakes it for a production default.
 *
 * Adviser capacities are deliberately uneven. Dr. Villaflor is capped at 3 so
 * that the capacity check and the rollback demonstration have a real target;
 * a uniform capacity of 5 would make "the adviser is full" impossible to show
 * without inventing data on stage.
 *
 * Two admins exist so the "last active admin" protection is testable.
 */
class UserSeeder extends Seeder
{
    private const PASSWORD = 'password';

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
        // Admins (seeded first so role enum already accepts 'admin')
        // -------------------------------------------------------------
        foreach ([
            ['System Administrator', 'admin@thesishub.test'],
            ['Backup Administrator', 'admin2@thesishub.test'],
        ] as [$name, $email]) {
            $this->upsertUser([
                'name' => $name,
                'email' => $email,
                'role' => 'admin',
            ], $passwordHash);
        }

        // -------------------------------------------------------------
        // Chair
        // -------------------------------------------------------------
        $chairId = $this->upsertUser([
            'name' => 'Maria Elena Santos',
            'email' => 'chair@thesishub.test',
            'role' => 'chair',
        ], $passwordHash);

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
            ], $passwordHash);

            $facultyId = DB::table('faculty_profiles')->where('user_id', $userId)->value('id')
                ?? DB::table('faculty_profiles')->insertGetId([
                    'user_id' => $userId,
                    'department_id' => $departmentId,
                    'employee_number' => $employeeNo,
                    'academic_rank' => $rank,
                    'max_advisees' => $maxAdvisees,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

            // Proficiency: the first specialization is the primary one (5),
            // the second is a supporting one (3). This is what lets the
            // matching screen say "strongest match" rather than "a match".
            foreach ($specs as $index => $specName) {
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
     * Create the user if absent, otherwise return the existing id.
     *
     * @param  array{name: string, email: string, role: string}  $attributes
     */
    private function upsertUser(array $attributes, string $passwordHash): int
    {
        $existing = DB::table('users')->where('email', $attributes['email'])->value('id');

        if ($existing !== null) {
            return (int) $existing;
        }

        return (int) DB::table('users')->insertGetId([
            'name' => $attributes['name'],
            'email' => $attributes['email'],
            'role' => $attributes['role'],
            'password' => $passwordHash,
            'is_active' => true,
            'email_verified_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
