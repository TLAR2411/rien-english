<?php

namespace App\Services\Learning\WritingAi;

use App\Models\Learning\WritingSubmission;

/**
 * Checks a student's writing: a score, the mistakes with corrections, and a
 * corrected text. Which checker runs is set by config learning.writing.ai.driver.
 */
interface WritingChecker
{
    /**
     * @return array The cleaned result, see WritingCheckResult::clean()
     *
     * @throws WritingCheckFailed when no result could be made
     */
    public function check(WritingSubmission $writing): array;
}
