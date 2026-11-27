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
 * - 3 words in a row without a wrong letter → double damage (super combo): the student's ultimate.
 * - 3 wrong letters in a row (no right letter between) → the computer's ultimate: the student loses
 *   double the damage of the computer's word.
 * - An ultimate pauses the fight for both sides for ULTIMATE_MS (the round clock keeps going):
 *   the student's keys typed then do nothing, and the computer's moves wait (its clock stops).
 * The same rules are in WEB/src/composables/games/useTypingFight.js (to show the fight live).
 */
class TypingFightReplay
{
    public const MAX_HP = 100;

    public const MISS_DAMAGE = 3;

    public const MAX_DAMAGE = 15;

    public const COMBO = 3;

    /** How long an ultimate pauses the fight (on screen: until the flying knee lands). */
    public const ULTIMATE_MS = 2800;

    /** Wrong letters in a row that give the computer its ultimate. */
    public const WRONG_IN_ROW = 3;

    public static function damageFor(string $word): int
    {
        return min(self::MAX_DAMAGE, 4 + strlen($word));
    }

    /**
     * An ultimate at $at: the computer's clock stops until $at + ULTIMATE_MS (a pause during a pause
     * only makes it longer). Gives back [paused until, how far its moves are now pushed back].
     *
     * @return array{0: int, 1: int}
     */
    public static function pause(int $at, int $pausedUntil, int $delay): array
    {
        $until = $at + self::ULTIMATE_MS;

        return [$until, $delay + $until - max($pausedUntil, $at)];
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
        $wrongInRow = 0;
        $youPausedUntil = 0;
        $wordStart = null;
        $stats = ['words_typed' => 0, 'letters_right' => 0, 'mistakes' => 0];
        $missed = [];
        $finishedWords = []; // [first key ms, last key ms, letters] of every word typed to the end

        // The computer: an ultimate pushes its moves back ($cpuDelay ms)
        $cpuIndex = 0;
        $cpuLetter = 0;
        $cpuDelay = 0;
        $cpuPausedUntil = 0;

        // Both lists in time order (the same time keeps the order sent)
        $keys = $this->byTime($keys);
        $cpuEvents = $this->byTime($cpuEvents);

        $endMs = $roundMs;
        $knockOut = false;
        $k = 0;
        $c = 0;

        // Merge the two lists in time order; when a key and a computer move have the same time, the key goes first
        while ($k < count($keys) || $c < count($cpuEvents)) {
            $keyMs = $k < count($keys) ? (int) $keys[$k][0] : PHP_INT_MAX;
            $cpuMs = $c < count($cpuEvents) ? (int) $cpuEvents[$c][0] + $cpuDelay : PHP_INT_MAX;
            if ($keyMs <= $cpuMs) {
                [$ms, $who, $value] = [$keyMs, 'key', $keys[$k++][1]];
            } else {
                [$ms, $who, $value] = [$cpuMs, 'cpu', (int) $cpuEvents[$c++][1]];
            }
            if ($ms >= $roundMs) {
                break;
            }

            if ($who === 'key') {
                if ($ms < $youPausedUntil) {
                    continue; // an ultimate is on: the key does nothing
                }
                $word = $words[$wordIndex % count($words)];
                $wordStart ??= $ms;
                if ($value === $word[$letter]) {
                    $wrongInRow = 0;
                    $letter++;
                    $stats['letters_right']++;
                    if ($letter >= strlen($word)) {
                        $damage = self::damageFor($word);
                        $stats['words_typed']++;
                        $clean = $wordMistakes === 0 ? $clean + 1 : 0;
                        if ($clean >= self::COMBO) {
                            $damage *= 2;
                            $clean = 0;
                            [$cpuPausedUntil, $cpuDelay] = self::pause($ms, $cpuPausedUntil, $cpuDelay);
                            $youPausedUntil = $ms + self::ULTIMATE_MS;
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
                    if (++$wrongInRow >= self::WRONG_IN_ROW) {
                        $you -= 2 * self::damageFor($cpuWords[$cpuIndex % count($cpuWords)]);
                        $wrongInRow = 0;
                        $youPausedUntil = $ms + self::ULTIMATE_MS;
                        [$cpuPausedUntil, $cpuDelay] = self::pause($ms, $cpuPausedUntil, $cpuDelay);
                    }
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

    /**
     * A list of [ms, …] in time order; the same time keeps the order sent.
     *
     * @param  array<int, array{0: int, 1: mixed}>  $list
     * @return array<int, array{0: int, 1: mixed}>
     */
    private function byTime(array $list): array
    {
        $list = array_values($list);
        $order = array_keys($list);
        usort($order, fn ($a, $b) => [(int) $list[$a][0], $a] <=> [(int) $list[$b][0], $b]);

        return array_map(fn ($i) => $list[$i], $order);
    }
}
