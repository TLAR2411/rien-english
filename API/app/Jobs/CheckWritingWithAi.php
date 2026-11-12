<?php

namespace App\Jobs;

use App\Enums\WritingAiStatus;
use App\Models\Learning\WritingSubmission;
use App\Services\Learning\WritingAi\WritingChecker;
use App\Services\Learning\WritingAi\WritingCheckFailed;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * AI check of one writing, in the background (needs `php artisan queue:work`).
 * Saves only the ai_* columns — the teacher's score, feedback and status are never touched.
 */
class CheckWritingWithAi implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 120;

    /** Seconds before the second try */
    public int $backoff = 20;

    public function __construct(public WritingSubmission $writing) {}

    public function handle(WritingChecker $checker): void
    {
        try {
            $result = $checker->check($this->writing);
        } catch (WritingCheckFailed $e) {
            if ($e->retryable && $this->attempts() < $this->tries) {
                $this->release($this->backoff);

                return;
            }
            $this->markFailed($e);

            return;
        }

        $this->writing->update([
            'ai_status' => WritingAiStatus::Done,
            'ai_score' => $result['score'],
            'ai_result' => $result,
            'ai_checked_at' => now(),
        ]);
    }

    /** Also called by Laravel when the job crashes or times out. */
    public function failed(?Throwable $e): void
    {
        $this->markFailed($e);
    }

    private function markFailed(?Throwable $e): void
    {
        Log::warning('AI writing check failed', ['writing_id' => $this->writing->id, 'error' => $e?->getMessage()]);
        $this->writing->update(['ai_status' => WritingAiStatus::Failed]);
    }
}
