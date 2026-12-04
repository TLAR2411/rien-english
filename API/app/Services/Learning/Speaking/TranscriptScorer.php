<?php

namespace App\Services\Learning\Speaking;

/**
 * Free speaking scores without any service (T104): the browser's speech recognition writes down what
 * the student said, and Laravel compares those words with the sentence, word by word.
 *   green  = the word was heard exactly (100)
 *   yellow = a close word was heard ("walk" for "walks"): 60–79
 *   red    = the word was not heard (0, "missed")
 * Score = the average of the word scores. It cannot judge single sounds, so there are no weak sounds
 * and no fluency score (null).
 */
class TranscriptScorer
{
    /** A heard word counts as "close" from this similarity (0–1, by letters). */
    private const CLOSE = 0.5;

    private const NUMBERS = [
        '0' => 'zero', '1' => 'one', '2' => 'two', '3' => 'three', '4' => 'four', '5' => 'five', '6' => 'six',
        '7' => 'seven', '8' => 'eight', '9' => 'nine', '10' => 'ten', '11' => 'eleven', '12' => 'twelve',
        '13' => 'thirteen', '14' => 'fourteen', '15' => 'fifteen', '16' => 'sixteen', '17' => 'seventeen',
        '18' => 'eighteen', '19' => 'nineteen', '20' => 'twenty', '30' => 'thirty', '40' => 'forty',
        '50' => 'fifty', '60' => 'sixty', '70' => 'seventy', '80' => 'eighty', '90' => 'ninety', '100' => 'hundred',
    ];

    /**
     * @param  array<int, string>  $transcripts  what the browser heard (its best guesses); the best match is kept
     */
    public function score(string $sentence, array $transcripts): array
    {
        $best = null;
        foreach ($transcripts as $transcript) {
            $result = $this->scoreOne($sentence, (string) $transcript);
            if ($best === null || $result['score'] > $best['score']) {
                $best = $result;
            }
        }

        return $best ?? $this->scoreOne($sentence, '');
    }

    /** The plain words heard: lowercase, numbers as words ("2" → "two"). */
    public static function heardWords(string $transcript): array
    {
        $words = [];
        foreach (preg_split('/\s+/u', trim($transcript), -1, PREG_SPLIT_NO_EMPTY) as $token) {
            $plain = PronunciationResult::plain($token);
            if ($plain !== '') {
                $words[] = self::NUMBERS[$plain] ?? $plain;
            }
        }

        return $words;
    }

    private function scoreOne(string $sentence, string $transcript): array
    {
        $sentenceWords = PronunciationResult::sentenceWords($sentence);
        $target = array_map([PronunciationResult::class, 'plain'], $sentenceWords);
        $heard = self::heardWords($transcript);
        $pairs = $this->align($target, $heard);

        $words = [];
        foreach ($sentenceWords as $i => $text) {
            $similarity = isset($pairs[$i]) ? $pairs[$i][1] : 0.0;
            $score = match (true) {
                $similarity >= 1.0 => 100,
                $similarity >= self::CLOSE => 60 + (int) round(($similarity - self::CLOSE) / (1 - self::CLOSE) * 19),
                default => 0,
            };
            $error = $score === 0 ? 'missed' : ($score < 100 ? 'mispronounced' : null);
            $words[] = [
                'text' => $text,
                'score' => $score,
                'error' => $error,
                'color' => PronunciationResult::color($score, $error),
                'sounds' => [],
            ];
        }

        $used = array_column($pairs, 0);
        $extra = array_values(array_unique(array_diff_key($heard, array_flip($used))));
        $count = max(1, count($words));
        $score = (int) round(array_sum(array_column($words, 'score')) / $count);
        $said = count(array_filter($words, fn ($w) => $w['error'] !== 'missed'));

        return [
            'score' => $score,
            'accuracy' => $score,
            'fluency' => null,
            'completeness' => (int) round(100 * $said / $count),
            'words' => $words,
            'extra_words' => array_slice($extra, 0, 10),
            'heard' => mb_substr(trim($transcript), 0, 300),
            'is_sample' => false,
            'source' => 'browser',
        ];
    }

    /**
     * Pair sentence words with heard words, in order, so that the total similarity is the highest
     * (a word may be missed, and extra words may be heard). Returns [sentence index => [heard index, similarity]].
     */
    private function align(array $target, array $heard): array
    {
        $n = count($target);
        $m = count($heard);
        $best = array_fill(0, $n + 1, array_fill(0, $m + 1, 0.0));

        for ($i = $n - 1; $i >= 0; $i--) {
            for ($j = $m - 1; $j >= 0; $j--) {
                $similarity = $this->similarity($target[$i], $heard[$j]);
                $pair = $similarity >= self::CLOSE ? $similarity + $best[$i + 1][$j + 1] : -1.0;
                $best[$i][$j] = max($pair, $best[$i + 1][$j], $best[$i][$j + 1]);
            }
        }

        $pairs = [];
        $i = $j = 0;
        while ($i < $n && $j < $m) {
            $similarity = $this->similarity($target[$i], $heard[$j]);
            if ($similarity >= self::CLOSE && abs($best[$i][$j] - ($similarity + $best[$i + 1][$j + 1])) < 1e-9) {
                $pairs[$i] = [$j, $similarity];
                $i++;
                $j++;
            } elseif ($best[$i + 1][$j] >= $best[$i][$j + 1]) {
                $i++;
            } else {
                $j++;
            }
        }

        return $pairs;
    }

    /** 1 = the same word, 0 = nothing alike (by letters). */
    private function similarity(string $a, string $b): float
    {
        if ($a === $b) {
            return 1.0;
        }
        $length = max(strlen($a), strlen($b));
        if ($length === 0 || min(strlen($a), strlen($b)) < 2) {
            return 0.0; // "a" / "I": only an exact match counts
        }

        return max(0.0, 1 - levenshtein($a, $b) / $length);
    }
}
