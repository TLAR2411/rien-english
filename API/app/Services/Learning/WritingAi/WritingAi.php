<?php

namespace App\Services\Learning\WritingAi;

use App\Enums\WritingAiStatus;
use App\Jobs\CheckWritingWithAi;
use App\Models\Learning\WritingSubmission;

/** Starts AI checks of writings (config learning.writing.ai). */
class WritingAi
{
    public static function isOn(): bool
    {
        return in_array(config('learning.writing.ai.driver'), ['fake', 'claude'], true);
    }

    /** Check a new writing, unless AI is off or the student used today's AI checks. */
    public static function checkNew(WritingSubmission $writing): void
    {
        if (! self::isOn()) {
            return;
        }

        $usedToday = WritingSubmission::where('user_id', $writing->user_id)
            ->whereKeyNot($writing->id)
            ->whereNotNull('ai_status')
            ->where('created_at', '>=', now()->startOfDay())
            ->count();

        if ($usedToday < config('learning.writing.ai.daily_limit')) {
            self::start($writing);
        }
    }

    /** Check (again) now — also used by the teacher's "Check again with AI". */
    public static function start(WritingSubmission $writing): void
    {
        $writing->update(['ai_status' => WritingAiStatus::Checking]);
        CheckWritingWithAi::dispatch($writing);
    }
}
