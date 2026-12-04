<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Adviser assignment history and the audit trail.
 *
 * `groups.adviser_id` is the current assignment — a fast, joinable pointer.
 * `adviser_assignments` is the full history: who assigned whom, when, why, and
 * whether it was a capacity override. Storing only the current value would lose
 * the answer to "why is this group with this adviser?", which is the exact
 * question the chair gets asked when a student complains.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('adviser_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('capstone_groups')->cascadeOnDelete();
            $table->foreignId('faculty_profile_id')->constrained()->restrictOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('assigned_at');
            $table->timestamp('ended_at')->nullable();
            $table->string('reason', 255)->nullable();

            // True when the chair deliberately exceeded the adviser's capacity.
            // Without this flag an override looks identical to a normal
            // assignment in the history, which defeats the purpose of keeping
            // history at all.
            $table->boolean('is_override')->default(false);
            $table->timestamps();

            $table->index(['group_id', 'ended_at']);
            $table->index(['faculty_profile_id', 'ended_at']);
        });

        // A group may have many assignments over time but only one active one.
        // A stored generated column that collapses to NULL once `ended_at` is
        // set gives us a partial-unique index in MySQL 8.
        DB::statement(
            'ALTER TABLE adviser_assignments
             ADD COLUMN active_group_id BIGINT UNSIGNED
                GENERATED ALWAYS AS (IF(ended_at IS NULL, group_id, NULL)) VIRTUAL,
             ADD UNIQUE KEY uq_one_active_assignment (active_group_id)'
        );

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();

            // nullOnDelete: if a user is removed, the log row survives with a
            // NULL actor rather than disappearing. An audit trail that can be
            // deleted by deleting its author is not an audit trail.
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

            $table->string('action', 40);           // 'proposal.approved', 'adviser.assigned'
            $table->string('entity_type', 60);      // 'proposal', 'group'
            $table->unsignedBigInteger('entity_id')->nullable();

            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();

            // Logs are append-only, so no updated_at.
            $table->timestamp('created_at')->useCurrent();

            $table->index(['entity_type', 'entity_id']);
            $table->index('created_at');
            $table->index('action');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('adviser_assignments');
    }
};
