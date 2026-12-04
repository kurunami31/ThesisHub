<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // MySQL ENUM modification - reversible with MODIFY COLUMN
        DB::statement("ALTER TABLE `users` MODIFY `role` ENUM('student','adviser','chair','admin') NOT NULL DEFAULT 'student'");
    }

    public function down(): void
    {
        // Revert: remove 'admin' from enum
        // First ensure no admin users exist (seeder guards this)
        DB::statement("UPDATE `users` SET `role` = 'student' WHERE `role` = 'admin'");
        DB::statement("ALTER TABLE `users` MODIFY `role` ENUM('student','adviser','chair') NOT NULL DEFAULT 'student'");
    }
};
