<?php

namespace App\Services\Learning;

use App\Models\Learning\Question;
use App\Models\Learning\Quiz;
use App\Models\Learning\QuizAttempt;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Grades a quiz on the server (PLAN.md rule: never in the browser) and saves the attempt.
 * How one answer is checked: AnswerChecker. Wrong answers go to the student's
 * "Practice my mistakes" list (MistakeBook). Answers the student already checked (QuizChecks, T89)
 * are scored instead of what the browser sends, then cleared.
 */
class QuizGrader
{
    public function __construct(private AnswerChecker $checker, private MistakeBook $mistakes, private QuizChecks $checks) {}

    /**
     * @param  array<int, mixed>  $answers  question_id => answer. Questions not in this quiz are ignored.
     */
    public function submit(User $student, Quiz $quiz, array $answers, ?CarbonInterface $startedAt = null): QuizAttempt
    {
        $quiz->loadMissing('questions.options');

        return DB::transaction(function () use ($student, $quiz, $answers, $startedAt) {
            // A checked answer is locked: it wins over the one sent now (same question id key)
            $answers = $this->checks->answers($student, $quiz) + $answers;

            $rows = $quiz->questions->map(function (Question $question) use ($answers) {
                $answer = $this->checker->clean($question, $answers[$question->id] ?? null);

                return [
                    'question_id' => $question->id,
                    'answer' => $answer,
                    'is_correct' => $this->checker->isCorrect($question, $answer),
                    'points' => $question->points,
                ];
            });

            $total = (int) $rows->sum('points');
            $score = (int) $rows->where('is_correct', true)->sum('points');
            $percent = $total > 0 ? (int) round($score * 100 / $total) : 0;

            $attempt = $student->quizAttempts()->create([
                'quiz_id' => $quiz->id,
                'score' => $score,
                'total' => $total,
                'percent' => $percent,
                'passed' => $percent >= $quiz->pass_score,
                'started_at' => $startedAt ?? now(),
                'finished_at' => now(),
            ]);

            $attempt->answers()->createMany($rows->map(fn (array $row) => Arr::except($row, 'points'))->all());
            $this->mistakes->record($student, $rows->pluck('is_correct', 'question_id')->all());
            $this->checks->clear($student, $quiz);

            return $attempt;
        });
    }
}
