<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Proposals, their token index, and the scores computed against the archive.
 *
 * `proposal_tokens` is the heart of the similarity engine. Instead of comparing
 * title strings at query time, every title is reduced once to a set of tokens.
 * Comparing two titles then becomes a set intersection — cheap, indexable, and
 * reproducible in both PHP and SQL.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proposals', function (Blueprint $table) {
            $table->id();
            // Explicit table name: `groups` is a reserved word in MySQL 8, so
            // the table is called capstone_groups and cannot be inferred from
            // the column name.
            $table->foreignId('group_id')->constrained('capstone_groups')->cascadeOnDelete();

            $table->string('title', 255);
            $table->text('abstract');

            // Kept alongside the raw title so we never re-normalize during a
            // search, and so a reviewer can see exactly what was compared.
            $table->string('normalized_title', 255)->nullable();

            $table->enum('status', [
                'draft', 'submitted', 'under_review', 'approved', 'rejected', 'revision',
            ])->default('draft');

            // Version history is a chain, not a separate table: a revision
            // points at the proposal it replaced. This keeps one table and one
            // index while preserving the full trail.
            $table->unsignedInteger('version')->default(1);
            $table->foreignId('parent_id')->nullable()
                ->constrained('proposals')->restrictOnDelete();

            // Highest internal similarity score seen at submission time.
            $table->decimal('similarity_score', 5, 4)->nullable();

            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('decision_notes')->nullable();

            $table->timestamps();

            $table->index(['status', 'submitted_at']);
            $table->index('group_id');

            // FULLTEXT powers the "quick keyword search" box on the chair
            // screen. It is deliberately NOT what the similarity engine uses —
            // FULLTEXT ranking is not a stable, explainable score, and the
            // rubric requires us to explain how the number was produced.
            $table->fullText(['title', 'abstract']);
        });

        DB::statement(
            'ALTER TABLE proposals
             ADD CONSTRAINT chk_similarity_score CHECK (similarity_score IS NULL OR similarity_score BETWEEN 0 AND 1)'
        );

        Schema::create('proposal_tokens', function (Blueprint $table) {
            $table->foreignId('proposal_id')->constrained()->cascadeOnDelete();
            $table->string('token', 64);

            // Term frequency: how many times the token appears in this title.
            // 1 for almost every token, but "system" often appears twice.
            $table->unsignedSmallInteger('tf')->default(1);

            // Composite primary key: a token appears once per proposal. This
            // is what makes the similarity join a set operation.
            $table->primary(['proposal_id', 'token']);

            // The reverse index. Without it, finding "which other proposals
            // contain this token" is a full scan.
            $table->index('token');
        });

        Schema::create('similarity_matches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proposal_id')->constrained()->cascadeOnDelete();
            $table->foreignId('matched_proposal_id')->constrained('proposals')->cascadeOnDelete();
            $table->enum('algorithm', ['jaccard', 'trigram', 'keyword_overlap']);
            $table->decimal('score', 5, 4);
            $table->timestamp('computed_at')->nullable();
            $table->timestamps();

            // One score per pair per algorithm. Recomputing updates rather than
            // stacking duplicates, which keeps the duplicate report honest.
            $table->unique(['proposal_id', 'matched_proposal_id', 'algorithm'], 'uq_match');
            $table->index(['proposal_id', 'score']);
        });

        DB::statement(
            'ALTER TABLE similarity_matches
             ADD CONSTRAINT chk_match_score CHECK (score BETWEEN 0 AND 1),
             ADD CONSTRAINT chk_match_not_self CHECK (proposal_id <> matched_proposal_id)'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('similarity_matches');
        Schema::dropIfExists('proposal_tokens');
        Schema::dropIfExists('proposals');
    }
};
