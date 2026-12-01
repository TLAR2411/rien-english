<?php

namespace App\Services\Learning;

use App\Models\Learning\SavedWord;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Daily word review (T71): saved words come back on the day they are due.
 * - "I knew it" → it waits longer each time: config learning.words.review_days (1, 3, 7, 14, 30 days).
 * - "I forgot"  → back to the start: it comes back tomorrow.
 */
class WordReviewer
{
    /** How many words the student saved (visible lessons only). */
    public function savedCount(User $student): int
    {
        return $student->savedWords()->visible()->count();
    }

    /** How many saved words are due today (visible lessons only). */
    public function dueCount(User $student): int
    {
        return $student->savedWords()->visible()->due()->count();
    }

    /** Today's words: the longest-waiting first, with their lesson. */
    public function dueWords(User $student): Collection
    {
        return $student->savedWords()->visible()->due()
            ->with('lessonWord.lesson')
            ->orderBy('due_at')
            ->orderBy('id')
            ->limit(config('learning.words.review_per_day'))
            ->get();
    }

    /** The next day a saved word comes back (null = none saved). */
    public function nextDueDate(User $student): ?string
    {
        return $student->savedWords()->visible()->min('due_at');
    }

    /** The student knew (or forgot) a word: pick its next day and log the review. */
    public function answer(User $student, SavedWord $word, bool $knew): SavedWord
    {
        $days = config('learning.words.review_days');

        $word->fill($knew
            ? ['step' => $word->step + 1, 'due_at' => today()->addDays($days[min($word->step, count($days) - 1)])]
            : ['step' => 0, 'due_at' => today()->addDay()]);
        $word->last_reviewed_at = now();

        DB::transaction(function () use ($student, $word, $knew) {
            $word->save();
            $student->wordReviews()->create(['lesson_word_id' => $word->lesson_word_id, 'knew' => $knew]);
        });

        return $word;
    }
}
