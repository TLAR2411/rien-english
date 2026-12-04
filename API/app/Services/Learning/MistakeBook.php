<?php

namespace App\Services\Learning;

use App\Models\Learning\Question;
use App\Models\Learning\StudentMistake;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * "Practice my mistakes" (T69): the quiz questions each student got wrong.
 * - A wrong answer in a lesson quiz puts the question in the list (or back in it).
 * - A right answer (in a later quiz or in a practice round) takes it out.
 * Answers are checked here, on the server (AnswerChecker), never in the browser.
 */
class MistakeBook
{
    public function __construct(private AnswerChecker $checker) {}

    /**
     * After a lesson quiz was graded (QuizGrader).
     *
     * @param  array<int, bool>  $results  question_id => answered right
     */
    public function record(User $student, array $results): void
    {
        $now = now();
        $wrong = array_keys(array_filter($results, fn (bool $right) => ! $right));
        $right = array_keys(array_filter($results));

        if ($wrong) {
            StudentMistake::upsert(
                array_map(fn (int $questionId) => [
                    'user_id' => $student->id,
                    'question_id' => $questionId,
                    'wrong_count' => 1,
                    'last_wrong_at' => $now,
                    'fixed_at' => null,
                ], $wrong),
                ['user_id', 'question_id'],
                ['wrong_count' => DB::raw('wrong_count + 1'), 'last_wrong_at' => $now, 'fixed_at' => null],
            );
        }

        if ($right) {
            $this->open($student)->whereIn('question_id', $right)->update(['fixed_at' => $now]);
        }
    }

    /** How many questions are still in the student's list. */
    public function count(User $student): int
    {
        return $this->open($student)->visible()->count();
    }

    /** The next practice round: the oldest mistakes first, with their question and lesson. */
    public function round(User $student): Collection
    {
        return $this->open($student)->visible()
            ->with(['question.options', 'question.quiz.lesson'])
            ->orderBy('last_wrong_at')
            ->orderBy('id')
            ->limit(config('learning.mistakes.per_round'))
            ->get();
    }

    /**
     * The student's mistakes with these questions (fixed or not) — what a practice round may check.
     * In the same order as $questionIds.
     */
    public function find(User $student, array $questionIds): Collection
    {
        return $student->mistakes()->visible()
            ->whereIn('question_id', $questionIds)
            ->with(['question.options', 'question.quiz.lesson'])
            ->get()
            ->sortBy(fn (StudentMistake $mistake) => array_search($mistake->question_id, $questionIds))
            ->values();
    }

    /**
     * Check a practice round: right → out of the list, wrong → stays (counted again).
     *
     * @param  Collection<int, StudentMistake>  $mistakes  from find()
     * @param  array<int, mixed>  $answers  question_id => answer
     * @return \Illuminate\Support\Collection<int, array{question: Question, answer: mixed, is_correct: bool}>
     */
    public function check(User $student, Collection $mistakes, array $answers): \Illuminate\Support\Collection
    {
        $now = now();

        $results = $mistakes->map(function (StudentMistake $mistake) use ($answers) {
            $answer = $this->checker->clean($mistake->question, $answers[$mistake->question_id] ?? null);

            return [
                'mistake' => $mistake,
                'question' => $mistake->question,
                'answer' => $answer,
                'is_correct' => $this->checker->isCorrect($mistake->question, $answer),
            ];
        });

        DB::transaction(function () use ($student, $results, $now) {
            foreach ($results as $result) {
                $mistake = $result['mistake'];

                if ($result['is_correct']) {
                    $mistake->fixed_at ??= $now;
                } else {
                    $mistake->fill(['wrong_count' => $mistake->wrong_count + 1, 'last_wrong_at' => $now, 'fixed_at' => null]);
                }
                $mistake->save();
            }

            $student->mistakePractices()->create([
                'score' => $results->where('is_correct', true)->count(),
                'total' => $results->count(),
            ]);
        });

        return $results->map(fn (array $result) => collect($result)->except('mistake')->all())->toBase();
    }

    /** The student's mistakes that are not fixed yet. */
    private function open(User $student): Builder
    {
        return StudentMistake::query()->where('user_id', $student->id)->open();
    }
}
