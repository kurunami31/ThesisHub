<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Split "what kind of account is this" away from the deprecated role column.
 *
 * The old `users.role` enum mixed two ideas: the kind of account (student,
 * faculty, admin) and one particular job (chair, adviser). That is why a
 * department chair could not also be recorded as an adviser, and why adding a
 * panel member needed a fourth role value.
 *
 * This migration adds the coarse classification only. The jobs themselves
 * live in `faculty_roles` (next migration), so one faculty member can hold
 * several at once.
 *
 * `role` is intentionally NOT dropped: reports, the API payload and the audit
 * trail still read it, and dropping it would break a rollback. It is marked
 * deprecated in the User model.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('account_type', ['student', 'faculty', 'admin'])
                ->default('student')
                ->after('role');

            $table->index('account_type');
        });

        // Backfill from the deprecated column. One statement per group so the
        // mapping is visible here rather than hidden in a loop, and so the
        // migration log shows exactly what changed.
        DB::table('users')->where('role', 'student')->update(['account_type' => 'student']);
        DB::table('users')->where('role', 'admin')->update(['account_type' => 'admin']);
        DB::table('users')->whereIn('role', ['adviser', 'chair'])->update(['account_type' => 'faculty']);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['account_type']);
            $table->dropColumn('account_type');
        });
    }
};
