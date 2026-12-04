<?php

namespace App\Services\Learning\Speaking;

/**
 * Scores how a student said a sentence (T97). Which one runs is set by config learning.speaking.driver:
 * AzurePronunciationAssessor (real) or FakePronunciationAssessor (sample scores, free).
 */
interface PronunciationAssessor
{
    /**
     * @param  string  $wav  a 16 kHz, 16-bit, mono WAV recording
     * @param  string  $sentence  the sentence the student had to say
     * @return array the cleaned result, see PronunciationResult::make()
     *
     * @throws SpeakingFailed when no score could be made
     */
    public function assess(string $wav, string $sentence): array;
}
