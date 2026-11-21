<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * "Practice my mistakes" (T69).
 * - student_mistakes: one row per student + quiz question they got wrong.
 *   fixed_at = they answered it right later (null = still in the list).
 * - mistake_practices: one row per practice round (for the streak).
 * Old quiz answers are added once here, so students see their mistakes at once.
 * users.id is a MEDIUMINT, so user columns use unsignedMediumInteger.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_mistakes', function (Blueprint $table) {
            $table->id();
            $table->unsignedMediumInteger('user_id');
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('wrong_count')->default(1);
            $table->timestamp('last_wrong_at');
            $table->timestamp('fixed_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'question_id']);
            $table->index(['user_id', 'fixed_at']);
        });

        Schema::create('mistake_practices', function (Blueprint $table) {
            $table->id();
            $table->unsignedMediumInteger('user_id');
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->unsignedSmallInteger('score'); // questions right
            $table->unsignedSmallInteger('total'); // questions in the round
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });

        $this->addOldMistakes();
    }

    public function down(): void
    {
        Schema::dropIfExists('mistake_practices');
        Schema::dropIfExists('student_mistakes');
    }

    /** Every question a student got wrong in an old quiz; fixed when their last answer to it was right. */
    private function addOldMistakes(): void
    {
        $book = [];

        DB::table('attempt_answers')
            ->join('quiz_attempts', 'quiz_attempts.id', '=', 'attempt_answers.quiz_attempt_id')
            ->select('quiz_attempts.user_id', 'attempt_answers.question_id', 'attempt_answers.is_correct')
            ->selectRaw('COALESCE(quiz_attempts.finished_at, quiz_attempts.created_at) as answered_at')
            ->orderBy('answered_at')
            ->orderBy('attempt_answers.id')
            ->lazy()
            ->each(function ($row) use (&$book) {
                $key = "{$row->user_id}:{$row->question_id}";

                if (! $row->is_correct) {
                    $book[$key] = [
                        'user_id' => $row->user_id,
                        'question_id' => $row->question_id,
                        'wrong_count' => ($book[$key]['wrong_count'] ?? 0) + 1,
                        'last_wrong_at' => $row->answered_at,
                        'fixed_at' => null,
                    ];
                } elseif (isset($book[$key])) {
                    $book[$key]['fixed_at'] = $row->answered_at;
                }
            });

        $now = now();
        foreach (array_chunk(array_values($book), 500) as $rows) {
            DB::table('student_mistakes')->insert(array_map(
                fn (array $row) => [...$row, 'created_at' => $now, 'updated_at' => $now],
                $rows,
            ));
        }
    }
};
