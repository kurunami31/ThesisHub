<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The faculty facts the eligibility and monitoring screens need.
 *
 * The existing columns already carry the spec's other names — employee_number,
 * max_advisees (capacity), academic_rank (rank) and department_id — so they are
 * reused rather than renamed. Renaming would break every query, seeder and
 * report that already reads them, and the task forbids it.
 *
 * `degree_field` is what the eligibility check reads: "does this person's
 * degree match the program they are about to advise?" The degree title itself
 * is kept for display only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('faculty_profiles', function (Blueprint $table) {
            $table->string('highest_degree', 80)->nullable()->after('academic_rank');
            $table->string('degree_field', 120)->nullable()->after('highest_degree');

            $table->enum('availability_status', [
                'available',
                'at_capacity',
                'on_leave',
                'unavailable',
                'inactive',
            ])->default('available')->after('max_advisees');

            $table->string('availability_note', 255)->nullable()->after('availability_status');

            $table->index('availability_status');
        });
    }

    public function down(): void
    {
        Schema::table('faculty_profiles', function (Blueprint $table) {
            $table->dropIndex(['availability_status']);
            $table->dropColumn([
                'highest_degree',
                'degree_field',
                'availability_status',
                'availability_note',
            ]);
        });
    }
};
