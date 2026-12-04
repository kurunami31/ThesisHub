<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Reference data: who the department is, what it teaches, and when.
 *
 * These four tables are pure lookup data. Nothing here depends on a student or
 * a proposal, which is why they migrate first — every later table points back
 * at them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();       // e.g. 'CCS'
            $table->string('name', 120);                // e.g. 'College of Computer Studies'
            $table->timestamps();
        });

        Schema::create('programs', function (Blueprint $table) {
            $table->id();

            // RESTRICT, not CASCADE: deleting a department must never silently
            // delete its programs and, transitively, every student's history.
            $table->foreignId('department_id')->constrained()->restrictOnDelete();

            $table->string('code', 10)->unique();       // e.g. 'BSIT'
            $table->string('name', 120);
            $table->timestamps();
        });

        Schema::create('specializations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained()->restrictOnDelete();
            $table->string('name', 80);                 // e.g. 'Data Science & Analytics'
            $table->string('description', 255)->nullable();
            $table->timestamps();

            // A department cannot define the same specialization twice. The
            // same name may exist in a different department, so the pair is
            // what must be unique — not the name alone.
            $table->unique(['department_id', 'name']);
        });

        Schema::create('academic_terms', function (Blueprint $table) {
            $table->id();
            $table->string('school_year', 9);           // '2025-2026'
            $table->enum('semester', ['1st', '2nd', 'summer']);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->boolean('is_active')->default(false);
            $table->timestamps();

            $table->unique(['school_year', 'semester']);
        });

        // Only one term may be active at a time. MySQL has no partial unique
        // index, so we use a generated column that is NULL whenever the row is
        // inactive. NULLs do not collide in a unique index, which gives us
        // "at most one row with is_active = 1" for free.
        DB::statement(
            'ALTER TABLE academic_terms
             ADD COLUMN active_flag TINYINT
                GENERATED ALWAYS AS (IF(is_active = 1, 1, NULL)) STORED,
             ADD UNIQUE KEY uq_single_active_term (active_flag)'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('academic_terms');
        Schema::dropIfExists('specializations');
        Schema::dropIfExists('programs');
        Schema::dropIfExists('departments');
    }
};
