<?php

namespace App\Services\Admin;

use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Creates a user + associated profile in a single transaction.
 *
 * Returns the User and the temporary password (if generated).
 */
class UserProvisioner
{
    /**
     * @param  array<int>  $specializationIds
     */
    public function create(
        string $name,
        string $email,
        string $role,
        string $password,
        ?int $programId = null,
        ?int $departmentId = null,
        ?string $employeeNumber = null,
        ?string $academicRank = null,
        int $maxAdvisees = 5,
        array $specializationIds = [],
        ?string $degreeField = null,
    ): User {
        return DB::transaction(function () use (
            $name,
            $email,
            $role,
            $password,
            $programId,
            $departmentId,
            $employeeNumber,
            $academicRank,
            $maxAdvisees,
            $specializationIds,
            $degreeField,
        ) {
            // The User model keeps `account_type` in step with the deprecated
            // `role` column on save, so the legacy form keeps working while
            // Phase 2 builds the type-specific one.
            $user = User::create([
                'name' => $name,
                'email' => $email,
                'role' => $role,
                'password' => Hash::make($password),
                'is_active' => true,
                'email_verified_at' => now(),
            ]);

            if ($user->isStudent()) {
                $user->studentProfile()->create([
                    'program_id' => $programId,
                    'student_number' => $this->generateStudentNumber(),
                    'year_level' => 4,
                ]);
            } elseif ($user->isFaculty()) {
                $profile = $user->facultyProfile()->create([
                    'department_id' => $departmentId,
                    'employee_number' => $employeeNumber,
                    'academic_rank' => $academicRank,
                    'max_advisees' => $maxAdvisees,
                    'degree_field' => $degreeField,
                    'availability_status' => 'available',
                ]);

                if (! empty($specializationIds)) {
                    $sync = [];
                    foreach ($specializationIds as $index => $specId) {
                        $sync[$specId] = ['proficiency' => $index === 0 ? 5 : 3];
                    }
                    $profile->specializations()->sync($sync);
                }
            }

            return $user;
        });
    }

    private function generateStudentNumber(): string
    {
        $year = now()->year;
        $count = StudentProfile::whereYear('created_at', $year)->count() + 1;

        return sprintf('%d-%04d', $year, $count);
    }
}
