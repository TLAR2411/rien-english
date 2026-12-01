<?php

namespace App\Services\Learning;

use App\Models\Core\Setting;
use App\Models\Learning\Question;
use App\Models\Learning\Quiz;
use App\Models\Learning\QuizAnswerCheck;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Check each quiz answer right away (T89). The answer is checked here, on the server.
 * The FIRST check of a question counts: later checks return it unchanged, and QuizGrader
 * scores it instead of what the browser sends at submit. So a student cannot see the
 * right answer and then change theirs. The checks are cleared when the quiz is submitted.
 *
 * Admin → Settings → "Quiz: check each answer" (on by default; config holds the default).
 */
class QuizChecks
{
    public function __construct(private AnswerChecker $checker) {}

    /** Admin → Settings: may students check each answer before they submit? */
    public function isOn(): bool
    {
        $value = Setting::where('key', 'quiz_check_each_answer')->value('value');

        return $value === null ? (bool) config('learning.quiz.check_each_answer') : in_array($value, ['1', 'true'], true);
    }

    /** Check one answer, or return the answer already checked for this question (it does not change). */
    public function check(User $student, Question $question, mixed $answer): QuizAnswerCheck
    {
        $existing = $this->find($student, $question);
        if ($existing) {
            return $existing;
        }

        $answer = $this->checker->clean($question, $answer);

        try {
            return QuizAnswerCheck::create([
                'user_id' => $student->id,
                'quiz_id' => $question->quiz_id,
                'question_id' => $question->id,
                'answer' => $answer,
                'is_correct' => $this->checker->isCorrect($question, $answer),
            ]);
        } catch (UniqueConstraintViolationException) {
            // Two checks at the same moment (double tap): the first one won
            return $this->find($student, $question);
        }
    }

    /** The student's checked answers in this quiz. */
    public function forQuiz(User $student, Quiz $quiz): Collection
    {
        return QuizAnswerCheck::where('user_id', $student->id)->where('quiz_id', $quiz->id)->get();
    }

    /**
     * question_id => checked answer (these win over the answers sent at submit).
     *
     * @return array<int, mixed>
     */
    public function answers(User $student, Quiz $quiz): array
    {
        return $this->forQuiz($student, $quiz)->pluck('answer', 'question_id')->all();
    }

    /** After a submit: the next try starts fresh. */
    public function clear(User $student, Quiz $quiz): void
    {
        QuizAnswerCheck::where('user_id', $student->id)->where('quiz_id', $quiz->id)->delete();
    }

    private function find(User $student, Question $question): ?QuizAnswerCheck
    {
        return QuizAnswerCheck::where('user_id', $student->id)->where('question_id', $question->id)->first();
    }
}
