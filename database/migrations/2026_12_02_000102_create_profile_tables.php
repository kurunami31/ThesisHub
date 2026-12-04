<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Profile tables: the 1:1 split of `users`.
 *
 * A student has a student number and a year level. An adviser has an employee
 * number and a capacity. Storing both in `users` would mean a table where half
 * the columns are always NULL for any given row — the classic signal that one
 * table is serving two different entities.
 *
 * Splitting them also means the database itself enforces "a student cannot
 * have a maximum advisee count", because the column does not exist for them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_profiles', function (Blueprint $table) {
            $table->id();

            // One profile per user, and deleting the user deletes the profile:
            // a profile has no meaning without its account.
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();

            $table->foreignId('program_id')->constrained()->restrictOnDelete();
            $table->string('student_number', 20)->unique();
            $table->unsignedTinyInteger('year_level')->default(4);
            $table->timestamps();

            $table->index(['program_id', 'year_level']);
        });

        Schema::create('faculty_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('department_id')->constrained()->restrictOnDelete();
            $table->string('employee_number', 20)->unique();
            $table->string('academic_rank', 60)->nullable();   // Instructor I, Assistant Professor...
            $table->unsignedTinyInteger('max_advisees')->default(5);
            $table->timestamps();
        });

        // Capacity must be a sane number. A CHECK constraint rejects the value
        // at the database layer, so a bug in a form or a seeder cannot create
        // an adviser with a capacity of 0 or 300.
        DB::statement(
            'ALTER TABLE faculty_profiles
             ADD CONSTRAINT chk_faculty_max_advisees CHECK (max_advisees BETWEEN 1 AND 20)'
        );

        // Which topics an adviser is qualified for. The proficiency column is
        // what lets the matching screen rank a 5 above a 2 instead of treating
        // every qualification as equal.
        Schema::create('faculty_specializations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('faculty_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('specialization_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('proficiency')->default(3);   // 1 = familiar, 5 = expert
            $table->timestamps();

            // A faculty member is tagged with a specialization once, not twice.
            $table->unique(['faculty_profile_id', 'specialization_id'], 'uq_faculty_specialization');
        });

        DB::statement(
            'ALTER TABLE faculty_specializations
             ADD CONSTRAINT chk_faculty_proficiency CHECK (proficiency BETWEEN 1 AND 5)'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('faculty_specializations');
        Schema::dropIfExists('faculty_profiles');
        Schema::dropIfExists('student_profiles');
    }
};
