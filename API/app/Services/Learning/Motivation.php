<?php

namespace App\Services\Learning;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Daily streak and lesson badges (T39). Worked out from what the student already did,
 * so nothing extra is saved and the streak updates as soon as they learn.
 *
 * A learning day = a day (app timezone, Asia/Phnom_Penh) with at least one of:
 * a finished lesson, a quiz, a writing sent, a matching game.
 */
class Motivation
{
    /**
     * current:    days in a row up to today (or up to yesterday, if today is not done yet)
     * best:       the longest run of days in a row
     * today_done: learned today already
     * week:       the last 7 days, oldest first: [{ date, active }]
     */
    public function streak(User $student): array
    {
        $days = $this->learningDays($student)->flip();
        $today = CarbonImmutable::today();

        $current = 0;
        $day = $days->has($today->toDateString()) ? $today : $today->subDay();
        while ($days->has($day->toDateString())) {
            $current++;
            $day = $day->subDay();
        }

        return [
            'current' => $current,
            'best' => max($current, $this->longestRun($days->keys())),
            'today_done' => $days->has($today->toDateString()),
            'week' => collect(range(6, 0))->map(fn (int $ago) => [
                'date' => $date = $today->subDays($ago)->toDateString(),
                'active' => $days->has($date),
            ])->all(),
        ];
    }

    /**
     * Today's goal on the Home tab (T53): lessons finished today (app timezone)
     * out of config learning.motivation.daily_goal.
     *
     * @return array{done: int, goal: int}
     */
    public function todayGoal(User $student): array
    {
        $today = CarbonImmutable::today();

        return [
            'done' => $student->lessonProgress()
                ->whereBetween('completed_at', [$today, $today->endOfDay()])
                ->count(),
            'goal' => (int) config('learning.motivation.daily_goal'),
        ];
    }

    /**
     * Lesson badges (config learning.motivation.lesson_badges): [{ lessons, earned, earned_at }].
     * Every finished lesson counts, so a badge never disappears.
     */
    public function badges(User $student): array
    {
        $finished = $student->lessonProgress()->orderBy('completed_at')->orderBy('id')->pluck('completed_at');

        return collect(config('learning.motivation.lesson_badges'))->map(fn (int $lessons) => [
            'lessons' => $lessons,
            'earned' => $finished->count() >= $lessons,
            'earned_at' => $finished->get($lessons - 1)?->toIso8601String(),
        ])->all();
    }

    /** The badge the student earned with their last finished lesson, if that count is a badge. */
    public function badgeJustEarned(User $student): ?int
    {
        $count = $student->lessonProgress()->count();

        return in_array($count, config('learning.motivation.lesson_badges'), true) ? $count : null;
    }

    /** Distinct learning days ('Y-m-d'), newest first, inside the streak window. */
    public function learningDays(User $student): Collection
    {
        $since = CarbonImmutable::today()->subDays(config('learning.motivation.streak_window_days'));

        $sources = [
            ['lesson_progress', 'completed_at'],
            ['quiz_attempts', 'finished_at'],
            ['writing_submissions', 'created_at'],
            ['word_match_attempts', 'created_at'],
            ['mistake_practices', 'created_at'],
            ['word_reviews', 'created_at'],
        ];

        $union = collect($sources)
            ->map(fn (array $source) => DB::table($source[0])
                ->selectRaw("DATE({$source[1]}) as day")
                ->where('user_id', $student->id)
                ->where($source[1], '>=', $since))
            ->reduce(fn ($all, $query) => $all ? $all->union($query) : $query);

        return DB::query()->fromSub($union, 'days')->distinct()->orderByDesc('day')->pluck('day')
            ->map(fn ($day) => substr((string) $day, 0, 10))
            ->values();
    }

    /** Longest run of days in a row in a list of 'Y-m-d' dates. */
    private function longestRun(Collection $days): int
    {
        $best = 0;
        $run = 0;
        $previous = null;

        foreach ($days->sort()->values() as $day) {
            $date = CarbonImmutable::parse($day);
            $run = $previous && $previous->addDay()->isSameDay($date) ? $run + 1 : 1;
            $best = max($best, $run);
            $previous = $date;
        }

        return $best;
    }
}
