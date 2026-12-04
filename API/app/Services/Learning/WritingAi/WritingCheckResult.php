<?php

namespace App\Services\Learning\WritingAi;

use Illuminate\Support\Str;

/**
 * The shape of an AI check, and the server-side clean-up of what the AI sent.
 * Never trust the AI blindly: scores are kept in 0–100, unknown mistake types
 * become "grammar", and a mistake whose text is not in the student's writing is dropped.
 */
class WritingCheckResult
{
    public const PARTS = ['grammar', 'vocabulary', 'organisation', 'task'];

    public const MISTAKE_TYPES = ['grammar', 'spelling', 'punctuation', 'word_choice'];

    private const MAX_MISTAKES = 20;

    private const MAX_TIPS = 3;

    /** JSON schema the AI must answer with (structured outputs). */
    public static function schema(): array
    {
        $text = ['type' => 'string'];
        $score = ['type' => 'integer', 'description' => '0 to 100'];

        return [
            'type' => 'object',
            'properties' => [
                'score' => $score,
                'scores' => [
                    'type' => 'object',
                    'properties' => array_fill_keys(self::PARTS, $score),
                    'required' => self::PARTS,
                    'additionalProperties' => false,
                ],
                'mistakes' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'original' => ['type' => 'string', 'description' => 'The wrong words, copied exactly from the student text'],
                            'correction' => $text,
                            'type' => ['type' => 'string', 'enum' => self::MISTAKE_TYPES],
                            'explanation' => ['type' => 'string', 'description' => 'One short sentence in simple English'],
                            'explanation_km' => ['type' => 'string', 'description' => 'The same explanation in Khmer'],
                        ],
                        'required' => ['original', 'correction', 'type', 'explanation', 'explanation_km'],
                        'additionalProperties' => false,
                    ],
                ],
                'corrected_text' => $text,
                'strengths' => ['type' => 'array', 'items' => $text],
                'next_steps' => ['type' => 'array', 'items' => $text],
                'summary_km' => ['type' => 'string', 'description' => 'Two short sentences of feedback in Khmer'],
            ],
            'required' => ['score', 'scores', 'mistakes', 'corrected_text', 'strengths', 'next_steps', 'summary_km'],
            'additionalProperties' => false,
        ];
    }

    /** Keep only safe, expected values. */
    public static function clean(array $raw, string $studentText): array
    {
        $score = fn ($value) => max(0, min(100, (int) round((float) $value)));
        $line = fn ($value, int $max = 500) => Str::limit(trim((string) $value), $max, '…');

        $mistakes = collect($raw['mistakes'] ?? [])
            ->filter(fn ($m) => is_array($m) && filled($m['original'] ?? null) && filled($m['correction'] ?? null))
            ->filter(fn ($m) => Str::contains($studentText, trim($m['original'])))
            ->map(fn ($m) => [
                'original' => $line($m['original'], 300),
                'correction' => $line($m['correction'], 300),
                'type' => in_array($m['type'] ?? null, self::MISTAKE_TYPES, true) ? $m['type'] : 'grammar',
                'explanation' => $line($m['explanation'] ?? ''),
                'explanation_km' => $line($m['explanation_km'] ?? ''),
            ])
            ->take(self::MAX_MISTAKES)
            ->values()
            ->all();

        $tips = fn ($list) => collect(is_array($list) ? $list : [])
            ->map(fn ($tip) => $line($tip, 300))->filter()->take(self::MAX_TIPS)->values()->all();

        return [
            'score' => $score($raw['score'] ?? 0),
            'scores' => collect(self::PARTS)->mapWithKeys(fn ($part) => [$part => $score($raw['scores'][$part] ?? 0)])->all(),
            'mistakes' => $mistakes,
            'corrected_text' => $line($raw['corrected_text'] ?? '', 20000),
            'strengths' => $tips($raw['strengths'] ?? []),
            'next_steps' => $tips($raw['next_steps'] ?? []),
            'summary_km' => $line($raw['summary_km'] ?? '', 1000),
        ];
    }
}
