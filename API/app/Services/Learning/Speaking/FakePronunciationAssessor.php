<?php

namespace App\Services\Learning\Speaking;

/**
 * Sample scores without calling Azure — free, for trying the screens (SPEAKING_DRIVER=fake).
 * The scores change with each recording, so "Try again" shows a new result, but they are
 * NOT a real check: the page says "Sample score".
 */
class FakePronunciationAssessor implements PronunciationAssessor
{
    /** Sounds Khmer speakers often find hard, used as sample "weak sounds". */
    private const HARD_SOUNDS = ['θ', 'ð', 'v', 'z', 'ʃ', 'r', 'l'];

    public function assess(string $wav, string $sentence): array
    {
        $seed = crc32($wav.$sentence);
        mt_srand($seed);

        $words = array_map(function (string $text) {
            $roll = mt_rand(0, 99);
            $score = match (true) {
                $roll < 70 => mt_rand(82, 100),
                $roll < 90 => mt_rand(62, 79),
                default => mt_rand(30, 55),
            };

            return [
                'Word' => PronunciationResult::plain($text),
                'AccuracyScore' => $score,
                'ErrorType' => $score < 60 ? 'Mispronunciation' : 'None',
                'Phonemes' => $score < 80 ? [['Phoneme' => self::HARD_SOUNDS[mt_rand(0, count(self::HARD_SOUNDS) - 1)], 'AccuracyScore' => $score - 10]] : [],
            ];
        }, PronunciationResult::sentenceWords($sentence));

        $accuracy = (int) round(collect($words)->avg('AccuracyScore'));
        $fluency = mt_rand(70, 98);
        mt_srand();

        return PronunciationResult::make([
            'AccuracyScore' => $accuracy,
            'FluencyScore' => $fluency,
            'CompletenessScore' => 100,
            'PronScore' => (int) round(0.6 * $accuracy + 0.2 * $fluency + 20),
            'Words' => $words,
        ], $sentence, isSample: true);
    }
}
