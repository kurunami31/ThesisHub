<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Reference data: the department, its programs, its specializations, and the
 * academic calendar the archive is spread across.
 *
 * Idempotent by design — running `db:seed` twice must not duplicate rows. Each
 * seeder checks for existing data before inserting, so a failed seed can be
 * re-run without `migrate:fresh`.
 */
class AcademicSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('Refusing to seed demo reference data while APP_ENV=production.');

            return;
        }

        $departmentId = DB::table('departments')->where('code', 'CCS')->value('id')
            ?? DB::table('departments')->insertGetId([
                'code' => 'CCS',
                'name' => 'College of Computer Studies',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

        $programs = [
            'BSIT' => 'BS Information Technology',
            'BSCS' => 'BS Computer Science',
            'BSIS' => 'BS Information Systems',
        ];

        foreach ($programs as $code => $name) {
            DB::table('programs')->updateOrInsert(
                ['code' => $code],
                [
                    'department_id' => $departmentId,
                    'name' => $name,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        $specializations = [
            'Web & Mobile Systems' => 'Client and server web development, mobile apps, UI engineering.',
            'Data Science & Analytics' => 'Statistics, forecasting, visualization, applied machine learning.',
            'Networks & Cybersecurity' => 'Infrastructure, monitoring, access control, embedded and IoT systems.',
            'Information Management' => 'Records, workflows, inventory, and organizational information systems.',
        ];

        foreach ($specializations as $name => $description) {
            DB::table('specializations')->updateOrInsert(
                ['department_id' => $departmentId, 'name' => $name],
                ['description' => $description, 'created_at' => now(), 'updated_at' => now()]
            );
        }

        // Eight school years, two semesters each. The archive spans the first
        // seven; the last is the active term that the demo works in.
        $startYear = 2019;

        for ($offset = 0; $offset < 8; $offset++) {
            $year = $startYear + $offset;
            $schoolYear = "{$year}-".($year + 1);

            foreach ([['1st', 8, 12], ['2nd', 1, 5]] as [$semester, $startMonth, $endMonth]) {
                $starts = Carbon::create($semester === '1st' ? $year : $year + 1, $startMonth, 1);
                $ends = Carbon::create($semester === '1st' ? $year : $year + 1, $endMonth, 28);

                DB::table('academic_terms')->updateOrInsert(
                    ['school_year' => $schoolYear, 'semester' => $semester],
                    [
                        'starts_on' => $starts->toDateString(),
                        'ends_on' => $ends->toDateString(),
                        'submission_opens_at' => $starts->copy()->startOfDay()->toDateTimeString(),
                        'submission_closes_at' => $ends->copy()->endOfDay()->toDateTimeString(),
                        // Only the most recent term is live. The generated
                        // column active_flag enforces that at the DB level.
                        'is_active' => $schoolYear === '2026-2027' && $semester === '1st',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }
        }
    }
}
