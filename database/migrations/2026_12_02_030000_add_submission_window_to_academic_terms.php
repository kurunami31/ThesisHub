<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('academic_terms', function (Blueprint $table) {
            $table->timestamp('submission_opens_at')->nullable()->after('ends_on');
            $table->timestamp('submission_closes_at')->nullable()->after('submission_opens_at');
        });
    }

    public function down(): void
    {
        Schema::table('academic_terms', function (Blueprint $table) {
            $table->dropColumn(['submission_opens_at', 'submission_closes_at']);
        });
    }
};
