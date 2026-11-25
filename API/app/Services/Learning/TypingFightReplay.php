<?php

namespace App\Services\Learning;

/**
 * Typing Fight judge (T80): replays one fight and works out the result.
 * The browser only sends the keys the student pressed and when (ms after the round started);
 * the computer's moves were decided by the server when the game started.
 * Both are put in time order and played with the game rules:
 *
 * - Both fighters start with 100 HP. HP 0 = knock-out; when time is up, more HP wins.
 * - Word typed right → damage = 4 + word length (at most 15).
 * - Wrong letter → the one who typed it loses 3 HP and must type the right letter.
 * - 3 words in a row without a wrong letter → double damage (super punch).
 * The same rules are in WEB/src/composables/games/useTypingFight.js (to show the fight live).
 */
class TypingFightReplay
{
    public const MAX_HP = 100;

    public const MISS_DAMAGE = 3;

    public const MAX_DAMAGE = 15;

    public const COMBO = 3;

    public static function damageFor(string $word): int
    {
        return min(self::MAX_DAMAGE, 4 + strlen($word));
    }

    /**
     * @param  array<int, string>  $words  the student's words, in order (used again from the start when all are typed)
     * @param  array<int, string>  $cpuWords  the computer's words, in order
     * @param  array<int, array{0: int, 1: int}>  $cpuEvents  [ms, 1 = right letter | 0 = wrong letter]
     * @param  array<int, array{0: int, 1: string}>  $keys  [ms, letter] typed by the student, in time order
     * @return array{result: string, knock_out: bool, end_ms: int, words_typed: int, letters_right: int, mistakes: int,
     *               hp_left: int, opponent_hp_left: int, missed: array<int, string>, finished_words: array<int, array{0: int, 1: int, 2: int}>}
     */
    public function run(array $words, array $cpuWords, array $cpuEvents, array $keys, int $roundMs): array
    {
        $you = self::MAX_HP;
        $cpu = self::MAX_HP;

        // The student
        $wordIndex = 0;
        $letter = 0;
        $wordMistakes = 0;
        $clean = 0;
        $wordStart = null;
        $stats = ['words_typed' => 0, 'letters_right' => 0, 'mistakes' => 0];
        $missed = [];
        $finishedWords = []; // [first key ms, last key ms, letters] of every word typed to the end

        // The computer
        $cpuIndex = 0;
        $cpuLetter = 0;

        // Time order; when a key and a computer move have the same time, the key goes first
        $events = [];
        foreach ($keys as $i => [$ms, $key]) {
            $events[] = [(int) $ms, 0, $i, 'key', $key];
        }
        foreach ($cpuEvents as $i => [$ms, $right]) {
            $events[] = [(int) $ms, 1, $i, 'cpu', (int) $right];
        }
        usort($events, fn ($a, $b) => [$a[0], $a[1], $a[2]] <=> [$b[0], $b[1], $b[2]]);

        $endMs = $roundMs;
        $knockOut = false;

        foreach ($events as [$ms, , , $who, $value]) {
            if ($ms >= $roundMs) {
                break;
            }

            if ($who === 'key') {
                $word = $words[$wordIndex % count($words)];
                $wordStart ??= $ms;
                if ($value === $word[$letter]) {
                    $letter++;
                    $stats['letters_right']++;
                    if ($letter >= strlen($word)) {
                        $damage = self::damageFor($word);
                        $stats['words_typed']++;
                        $clean = $wordMistakes === 0 ? $clean + 1 : 0;
                        if ($clean >= self::COMBO) {
                            $damage *= 2;
                            $clean = 0;
                        }
                        $cpu -= $damage;
                        $finishedWords[] = [$wordStart, $ms, strlen($word)];
                        $wordIndex++;
                        $letter = 0;
                        $wordMistakes = 0;
                        $wordStart = null;
                    }
                } else {
                    $you -= self::MISS_DAMAGE;
                    $clean = 0;
                    $wordMistakes++;
                    $stats['mistakes']++;
                    $missed[$word] = true;
                }
            } elseif ($value === 1) {
                $cpuWord = $cpuWords[$cpuIndex % count($cpuWords)];
                $cpuLetter++;
                if ($cpuLetter >= strlen($cpuWord)) {
                    $you -= self::damageFor($cpuWord);
                    $cpuIndex++;
                    $cpuLetter = 0;
                }
            } else {
                $cpu -= self::MISS_DAMAGE;
            }

            if ($you <= 0 || $cpu <= 0) {
                $endMs = $ms;
                $knockOut = true;
                break;
            }
        }

        $you = max(0, $you);
        $cpu = max(0, $cpu);

        return [
            'result' => $you > $cpu ? 'win' : ($you < $cpu ? 'lose' : 'draw'),
            'knock_out' => $knockOut,
            'end_ms' => $endMs,
            ...$stats,
            'hp_left' => $you,
            'opponent_hp_left' => $cpu,
            'missed' => array_keys($missed),
            'finished_words' => $finishedWords,
        ];
    }
}
