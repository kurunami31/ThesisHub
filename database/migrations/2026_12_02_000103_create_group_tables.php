<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Capstone capstone_groups and their membership.
 *
 * A group belongs to exactly one term and one program. Membership is many-to-
 * many because a student can, over their stay, belong to more than one group
 * across different terms — but never twice to the same group.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('capstone_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_term_id')->constrained()->restrictOnDelete();
            $table->foreignId('program_id')->constrained()->restrictOnDelete();
            $table->foreignId('leader_student_id')->constrained('student_profiles')->restrictOnDelete();

            // Nullable until an adviser is assigned. RESTRICT because an
            // adviser with live capstone_groups must be unassigned, not deleted.
            $table->foreignId('adviser_id')->nullable()
                ->constrained('faculty_profiles')->restrictOnDelete();

            $table->string('code', 20);                 // 'BSIT-4A-G2'
            $table->enum('status', ['forming', 'active', 'completed'])->default('forming');
            $table->timestamps();

            // Group codes are only unique within a term. 'BSIT-4A-G2' may exist
            // again next year, which is why the pair is the key, not the code.
            $table->unique(['academic_term_id', 'code']);
            $table->index(['adviser_id', 'status']);
        });

        Schema::create('group_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('capstone_groups')->cascadeOnDelete();
            $table->foreignId('student_profile_id')->constrained()->cascadeOnDelete();
            $table->enum('role_in_group', ['leader', 'member'])->default('member');
            $table->timestamp('joined_at')->nullable();
            $table->timestamps();

            // The same student cannot appear twice in one group.
            $table->unique(['group_id', 'student_profile_id']);
        });

        // A student may lead only one group per term, but may be a member of
        // only one group per term either. Enforced with a trigger-free approach:
        // a generated column that concatenates term + student for leader rows.
        // (Membership uniqueness across terms is enforced in the service layer,
        // because it spans two tables.)
        DB::statement(
            'ALTER TABLE capstone_groups
             ADD COLUMN leader_term_key VARCHAR(40)
                GENERATED ALWAYS AS (CONCAT(academic_term_id, "-", leader_student_id)) STORED,
             ADD UNIQUE KEY uq_one_group_per_leader_term (leader_term_key)'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('group_members');
        Schema::dropIfExists('capstone_groups');
    }
};
