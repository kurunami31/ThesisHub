<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Seed order matters and is not alphabetical:
 *
 *   1. AcademicSeeder      — departments, programs, specializations, terms
 *   2. UserSeeder          — chair, advisers, students (needs the above)
 *   3. ArchiveSeeder       — historical titles (needs students and terms)
 *   4. DemoWorkflowSeeder  — live-term scenarios (needs the archive to score against)
 *
 * Every seeder refuses to run when APP_ENV=production. The demo accounts all
 * share the password "password", so seeding them into a live database would
 * create known-credential administrators.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('Refusing to seed demo data while APP_ENV=production.');

            return;
        }

        $this->call([
            AcademicSeeder::class,
            UserSeeder::class,
            ArchiveSeeder::class,
            DemoWorkflowSeeder::class,
        ]);
    }
}
