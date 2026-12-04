<?php

namespace App\Services\Learning\Speaking;

/**
 * Turns a pronunciation answer (Azure's JSON shape) into what we save and show (T97).
 * Never trust it blindly: scores are kept in 0–100 and the words are matched back to the
 * sentence, so the page shows the sentence as the teacher wrote it (with capitals and . , ?).
 *
 * Result:
 *   score, accuracy, fluency, completeness  0–100
 *   words: [{ text, score, error, color, sounds }]
 *     text   the word as written in the sentence ("Hello,")
 *     score  0–100 (0 for a missed word)
 *     error  null | "mispronounced" | "missed"
 *     color  green | yellow | red (config learning.speaking.good_score / ok_score)
 *     sounds up to 3 weak sounds of the word (IPA, e.g. "θ"), weakest first
 *   extra_words  words the student said that are not in the sentence
 */
class PronunciationResult
{
    private const MAX_SOUNDS = 3;

    /** The words of a sentence, as written ("Hello," "my" "name"). A lone "-" joins the word before it. */
    public static function sentenceWords(string $sentence): array
    {
        $words = [];
        foreach (preg_split('/\s+/u', trim($sentence), -1, PREG_SPLIT_NO_EMPTY) as $token) {
            if (self::plain($token) === '' && $words) {
                $words[count($words) - 1] .= ' '.$token;
            } else {
                $words[] = $token;
            }
        }

        return $words;
    }

    /** "Hello," → "hello"; "don't" → "don't" (what speech services send back). */
    public static function plain(string $word): string
    {
        return trim(preg_replace("/[^a-z0-9']+/", '', mb_strtolower(strtr($word, ['’' => "'", '‘' => "'"]))), "'");
    }

    /**
     * @param  array  $best  NBest[0] of an Azure answer (scores at the top or inside "PronunciationAssessment")
     */
    public static function make(array $best, string $sentence, bool $isSample = false): array
    {
        $scores = self::scores($best);

        $spoken = [];
        $extra = [];
        foreach ((array) ($best['Words'] ?? []) as $word) {
            if (! is_array($word)) {
                continue;
            }
            $assessment = is_array($word['PronunciationAssessment'] ?? null) ? $word['PronunciationAssessment'] : $word;
            $error = (string) ($assessment['ErrorType'] ?? 'None');
            $text = (string) ($word['Word'] ?? '');
            if ($error === 'Insertion') {
                $extra[] = self::plain($text);

                continue;
            }
            $spoken[] = [
                'plain' => self::plain($text),
                'score' => $error === 'Omission' ? 0 : self::score($assessment['AccuracyScore'] ?? 0),
                'error' => match ($error) {
                    'Omission' => 'missed',
                    'Mispronunciation' => 'mispronounced',
                    default => null,
                },
                'sounds' => self::weakSounds($word),
            ];
        }

        $words = self::matchSentence(self::sentenceWords($sentence), $spoken);

        // Sanity check: a missed word means the sentence is not complete
        $missed = collect($words)->where('error', 'missed')->count();
        $completeness = $scores['completeness'];
        if ($words && $missed) {
            $completeness = min($completeness, (int) round(100 * (count($words) - $missed) / count($words)));
        }

        return [
            'score' => $scores['score'],
            'accuracy' => $scores['accuracy'],
            'fluency' => $scores['fluency'],
            'completeness' => $completeness,
            'words' => $words,
            'extra_words' => array_values(array_filter(array_unique($extra))),
            'is_sample' => $isSample,
            'source' => $isSample ? 'fake' : 'azure',
        ];
    }

    public static function color(int $score, ?string $error = null): string
    {
        return match (true) {
            $error === 'missed' => 'red',
            $score >= (int) config('learning.speaking.good_score') => 'green',
            $score >= (int) config('learning.speaking.ok_score') => 'yellow',
            default => 'red',
        };
    }

    private static function score(mixed $value): int
    {
        return max(0, min(100, (int) round((float) $value)));
    }

    /** Overall, accuracy, fluency and completeness (overall: PronScore, or the average when missing). */
    private static function scores(array $best): array
    {
        $source = is_array($best['PronunciationAssessment'] ?? null) ? $best['PronunciationAssessment'] : $best;
        $accuracy = self::score($source['AccuracyScore'] ?? 0);
        $fluency = self::score($source['FluencyScore'] ?? 0);
        $completeness = self::score($source['CompletenessScore'] ?? 0);

        return [
            'score' => isset($source['PronScore'])
                ? self::score($source['PronScore'])
                : (int) round(($accuracy + $fluency + $completeness) / 3),
            'accuracy' => $accuracy,
            'fluency' => $fluency,
            'completeness' => $completeness,
        ];
    }

    /** Up to 3 sounds of a word that were not said well, weakest first. */
    private static function weakSounds(array $word): array
    {
        $ok = (int) config('learning.speaking.ok_score');

        return collect((array) ($word['Phonemes'] ?? []))
            ->filter(fn ($p) => is_array($p) && filled($p['Phoneme'] ?? null))
            ->map(fn ($p) => [
                'sound' => mb_substr((string) $p['Phoneme'], 0, 8),
                'score' => self::score(($p['PronunciationAssessment']['AccuracyScore'] ?? null) ?? $p['AccuracyScore'] ?? 0),
            ])
            ->filter(fn ($p) => $p['score'] < $ok)
            ->sortBy('score')
            ->take(self::MAX_SOUNDS)
            ->values()
            ->all();
    }

    /**
     * Put each scored word back on the sentence's own words, in order.
     * A sentence word that was not in the answer counts as missed.
     */
    private static function matchSentence(array $sentenceWords, array $spoken): array
    {
        $next = 0;
        $words = [];

        foreach ($sentenceWords as $text) {
            $plain = self::plain($text);
            $found = null;
            // Look a few words ahead (the service may split or join a word differently)
            for ($i = $next; $i < min(count($spoken), $next + 3); $i++) {
                if ($spoken[$i]['plain'] === $plain) {
                    $found = $i;
                    break;
                }
            }
            if ($found === null && isset($spoken[$next]) && $plain !== '' && count($spoken) === count($sentenceWords)) {
                $found = $next; // same number of words: keep the order
            }

            if ($found === null) {
                $words[] = ['text' => $text, 'score' => 0, 'error' => 'missed', 'color' => 'red', 'sounds' => []];

                continue;
            }

            $word = $spoken[$found];
            $next = $found + 1;
            $words[] = [
                'text' => $text,
                'score' => $word['score'],
                'error' => $word['error'],
                'color' => self::color($word['score'], $word['error']),
                'sounds' => $word['error'] === 'missed' ? [] : $word['sounds'],
            ];
        }

        return $words;
    }
}
