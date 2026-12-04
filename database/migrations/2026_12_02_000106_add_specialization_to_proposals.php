<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A proposal declares which specialization track it belongs to.
 *
 * Without this column, "is this adviser qualified for this group?" is
 * unanswerable — the system would know what an adviser specializes in but not
 * what the group actually needs. It is also what makes the mismatched-
 * assignment report possible.
 *
 * Nullable because archived titles were imported before tracks were recorded,
 * and because a student may not have chosen one on a draft.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('proposals', function (Blueprint $table) {
            $table->foreignId('specialization_id')
                ->nullable()
                ->after('group_id')
                ->constrained()
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('proposals', function (Blueprint $table) {
            $table->dropConstrainedForeignId('specialization_id');
        });
    }
};
