<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Daily word review (T71).
 * - saved_words.step: how many times in a row the student knew the word
 *   (picks the next wait: config learning.words.review_days).
 * - saved_words.due_at: the day the word comes back for review.
 *   Words saved before this task are due today.
 * - word_reviews: one row per "I knew it" / "I forgot" (for the streak).
 * users.id is a MEDIUMINT, so the user column uses unsignedMediumInteger.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('saved_words', function (Blueprint $table) {
            $table->unsignedTinyInteger('step')->default(0)->after('lesson_word_id');
            $table->date('due_at')->nullable()->after('step');
            $table->timestamp('last_reviewed_at')->nullable()->after('due_at');

            $table->index(['user_id', 'due_at']);
        });

        DB::table('saved_words')->whereNull('due_at')->update(['due_at' => now()->toDateString()]);

        Schema::create('word_reviews', function (Blueprint $table) {
            $table->id();
            $table->unsignedMediumInteger('user_id');
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreignId('lesson_word_id')->constrained()->cascadeOnDelete();
            $table->boolean('knew');
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('word_reviews');

        Schema::table('saved_words', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'due_at']);
            $table->dropColumn(['step', 'due_at', 'last_reviewed_at']);
        });
    }
};
