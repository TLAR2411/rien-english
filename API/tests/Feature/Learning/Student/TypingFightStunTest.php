<?php

namespace Tests\Feature\Learning\Student;

use App\Services\Learning\TypingFightReplay;
use Tests\TestCase;

/**
 * Typing Fight — a super combo (3 words in a row with no wrong letter) stuns the computer:
 * its moves wait for TypingFightReplay::STUN_MS, then go on (the judge replays it the same way
 * as the browser shows it).
 */
class TypingFightStunTest extends TestCase
{
    /** Keys for words typed right, one after another, 100 ms a letter from $ms. */
    private function keys(array $words, int $ms = 100): array
    {
        $keys = [];
        foreach ($words as $word) {
            foreach (str_split($word) as $letter) {
                $keys[] = [$ms, $letter];
                $ms += 100;
            }
        }

        return $keys;
    }

    public function test_the_computer_waits_while_it_is_stunned(): void
    {
        // cat, dog, sun clean → the super combo lands at 900 ms (the last "n")
        $keys = $this->keys(['cat', 'dog', 'sun']);
        // Without the stun the computer would finish "ab" at 1100 ms (−6 HP for the student)
        $cpuMoves = [[1000, 1], [1100, 1]];

        $short = app(TypingFightReplay::class)->run(['cat', 'dog', 'sun'], ['ab'], $cpuMoves, $keys, 3500);
        $this->assertSame(100, $short['hp_left']); // its moves moved to 3800 / 3900 ms: after the round
        $this->assertSame(100 - 7 - 7 - 14, $short['opponent_hp_left']);

        $long = app(TypingFightReplay::class)->run(['cat', 'dog', 'sun'], ['ab'], $cpuMoves, $keys, 10000);
        $this->assertSame(94, $long['hp_left']); // the stun is over: the computer goes on
    }

    public function test_no_stun_without_three_clean_words(): void
    {
        $keys = $this->keys(['cat', 'dog']);

        $result = app(TypingFightReplay::class)->run(['cat', 'dog'], ['ab'], [[1000, 1], [1100, 1]], $keys, 3500);

        $this->assertSame(94, $result['hp_left']);
    }

    public function test_a_stun_during_a_stun_only_makes_it_longer(): void
    {
        // First stun at 1000 → until 3800, moves pushed back 2800 ms
        [$until, $delay] = TypingFightReplay::stun(1000, 0, 0);
        $this->assertSame([1000 + TypingFightReplay::STUN_MS, TypingFightReplay::STUN_MS], [$until, $delay]);

        // Second stun at 3000 (still stunned) → until 5800, pushed back 2000 ms more
        [$until, $delay] = TypingFightReplay::stun(3000, $until, $delay);
        $this->assertSame([3000 + TypingFightReplay::STUN_MS, TypingFightReplay::STUN_MS + 2000], [$until, $delay]);
    }
}
