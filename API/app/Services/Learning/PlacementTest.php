<?php

namespace App\Services\Learning;

use App\Models\Learning\Level;
use App\Models\Learning\PlacementQuestion;
use App\Models\Learning\PlacementResult;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The placement test (T38): mixed questions from easy (A1) to harder (B1).
 * Graded here, on the server. The result suggests a starting level and saves it
 * as the student's level (users.level_id — the level in the top bar).
 */
class PlacementTest
{
    public function __construct(private AnswerChecker $checker) {}

    /** The questions, easy to hard: by level, then by their own order. */
    public function questions(): Collection
    {
        return PlacementQuestion::query()
            ->with(['options', 'level:id,code,sort_order'])
            ->join('levels', 'levels.id', '=', 'placement_questions.level_id')
            ->orderBy('levels.sort_order')
            ->orderBy('placement_questions.sort_order')
            ->orderBy('placement_questions.id')
            ->select('placement_questions.*')
            ->get();
    }

    /**
     * @param  array<int, mixed>  $answers  question_id => answer. Missing answers count as wrong.
     */
    public function submit(User $student, array $answers): PlacementResult
    {
        $questions = $this->questions();
        $passPercent = config('learning.placement.pass_percent');

        $levels = $questions->groupBy('level_id')->map(function (Collection $group) use ($answers, $passPercent) {
            $correct = $group->filter(fn (PlacementQuestion $question) => $this->checker->isCorrect(
                $question,
                $this->checker->clean($question, $answers[$question->id] ?? null),
            ))->count();
            $percent = (int) round($correct * 100 / $group->count());

            return [
                'level' => $group->first()->level,
                'correct' => $correct,
                'total' => $group->count(),
                'percent' => $percent,
                'passed' => $percent >= $passPercent,
            ];
        })->values();

        $suggested = $this->suggestedLevel($levels->all());

        return DB::transaction(function () use ($student, $levels, $suggested) {
            $student->forceFill(['level_id' => $suggested?->id])->saveQuietly();

            return $student->placementResults()->create([
                'level_id' => $suggested?->id,
                'score' => $levels->sum('correct'),
                'total' => $levels->sum('total'),
                'levels' => $levels->map(fn (array $row) => ['code' => $row['level']->code, ...collect($row)->except('level')])->all(),
            ]);
        });
    }

    /**
     * The first level the student does not know yet.
     * Knows every tested level → the next level after them (or the last one, if there is none).
     */
    private function suggestedLevel(array $levels): ?Level
    {
        foreach ($levels as $row) {
            if (! $row['passed']) {
                return $row['level'];
            }
        }

        $last = end($levels)['level'] ?? null;

        return $last
            ? Level::where('sort_order', '>', $last->sort_order)->ordered()->first() ?? $last
            : null;
    }
}
