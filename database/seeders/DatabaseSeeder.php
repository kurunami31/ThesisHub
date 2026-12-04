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
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AcademicSeeder::class,
            UserSeeder::class,
            ArchiveSeeder::class,
            DemoWorkflowSeeder::class,
        ]);
    }
}
