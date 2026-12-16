<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The jobs a faculty member holds — several at once, each optionally scoped.
 *
 * A row means "this person may act as <role> for <program> in <term>". A null
 * program or term means "every program" or "every term", which is how the
 * existing department chair keeps exactly the access they have today.
 *
 * Revoking sets revoked_at instead of deleting: the history of who was a
 * program head in 2024 is the answer to a real question, and a deleted row
 * cannot answer it.
 *
 * Uniqueness needs three generated columns. MySQL treats NULLs in a unique
 * index as distinct, so (person, role, NULL, NULL) could be inserted twice.
 * COALESCE-ing the scope to 0 makes "no program" a real value, and collapsing
 * revoked_at to NULL in `active_role` means a revoked grant stops blocking a
 * new one at the same scope. This is the same pattern already used for
 * academic_terms.active_flag and adviser_assignments.active_group_id.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('faculty_roles', function (Blueprint $table) {
            $table->id();

            $table->foreignId('faculty_profile_id')->constrained()->cascadeOnDelete();

            $table->enum('role', [
                'adviser',
                'panel_member',
                'panel_chair',
                'program_head',
                'coordinator',
                'admin_employee',
            ]);

            // Scope. RESTRICT rather than CASCADE: deleting a program must not
            // silently erase the record of who coordinated it.
            $table->foreignId('program_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('academic_term_id')->nullable()->constrained()->restrictOnDelete();

            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('assigned_at');

            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('revocation_reason', 255)->nullable();

            $table->timestamps();

            $table->index(['faculty_profile_id', 'revoked_at']);
            $table->index(['role', 'program_id']);
            $table->index('academic_term_id');
        });

        DB::statement(
            'ALTER TABLE faculty_roles
             ADD COLUMN program_key BIGINT UNSIGNED
                GENERATED ALWAYS AS (COALESCE(program_id, 0)) VIRTUAL,
             ADD COLUMN term_key BIGINT UNSIGNED
                GENERATED ALWAYS AS (COALESCE(academic_term_id, 0)) VIRTUAL,
             ADD COLUMN active_role TINYINT
                GENERATED ALWAYS AS (IF(revoked_at IS NULL, 1, NULL)) VIRTUAL,
             ADD UNIQUE KEY uq_faculty_role_scope
                (faculty_profile_id, role, program_key, term_key, active_role)'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('faculty_roles');
    }
};
