<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * AI check of a student's writing (T35c): a quick first score + corrections.
 * The teacher's review (score, feedback, status) stays the final result.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('writing_submissions', function (Blueprint $table) {
            $table->string('ai_status', 20)->nullable()->after('reviewed_at');   // checking | done | failed
            $table->unsignedTinyInteger('ai_score')->nullable()->after('ai_status');
            $table->json('ai_result')->nullable()->after('ai_score');            // sub-scores, mistakes, corrected text …
            $table->timestamp('ai_checked_at')->nullable()->after('ai_result');
        });
    }

    public function down(): void
    {
        Schema::table('writing_submissions', function (Blueprint $table) {
            $table->dropColumn(['ai_status', 'ai_score', 'ai_result', 'ai_checked_at']);
        });
    }
};
