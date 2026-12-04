<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Check each quiz answer right away (T89).
 * - quiz_answer_checks: an answer the student already checked. The first check counts: it cannot be
 *   changed and it is the one scored at submit (then the rows are cleared).
 * - Admin → Settings: "Quiz: check each answer" on / off (on by default).
 */
return new class extends Migration
{
    private const SETTING = 'quiz_check_each_answer';

    public function up(): void
    {
        Schema::create('quiz_answer_checks', function (Blueprint $table) {
            $table->id();
            $table->unsignedMediumInteger('user_id'); // users.id is a medium integer
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->json('answer');
            $table->boolean('is_correct');
            $table->timestamps();

            $table->unique(['user_id', 'question_id']);
            $table->index(['user_id', 'quiz_id']);
        });

        $now = now();
        DB::table('settings')->insertOrIgnore([
            'key' => self::SETTING,
            'name' => 'Quiz: check each answer right away',
            'type' => 'bool',
            'value' => '1',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        DB::table('settings')->where('key', self::SETTING)->delete();
        Schema::dropIfExists('quiz_answer_checks');
    }
};
