<?php

namespace Tests\Feature\Learning\Student;

use App\Services\Learning\TypingFightReplay;
use Tests\TestCase;

/**
 * Typing Fight ultimates: a super combo (3 words in a row with no wrong letter) is the student's,
 * 3 wrong letters in a row give the computer its own (double damage). An ultimate pauses the fight
 * for both for TypingFightReplay::ULTIMATE_MS: the computer's moves wait, the student's keys do
 * nothing (the judge replays it the same way as the browser shows it).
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

    public function test_a_pause_during_a_pause_only_makes_it_longer(): void
    {
        // First stun at 1000 → until 3800, moves pushed back 2800 ms
        [$until, $delay] = TypingFightReplay::pause(1000, 0, 0);
        $this->assertSame([1000 + TypingFightReplay::ULTIMATE_MS, TypingFightReplay::ULTIMATE_MS], [$until, $delay]);

        // Second stun at 3000 (still stunned) → until 5800, pushed back 2000 ms more
        [$until, $delay] = TypingFightReplay::pause(3000, $until, $delay);
        $this->assertSame([3000 + TypingFightReplay::ULTIMATE_MS, TypingFightReplay::ULTIMATE_MS + 2000], [$until, $delay]);
    }

    public function test_three_wrong_letters_in_a_row_give_the_computer_its_ultimate(): void
    {
        // x, x, x at 100–300 ms: −3 −3 −3, then the ultimate: 2 × damage of "dog" (7) = −14
        $keys = [[100, 'x'], [200, 'x'], [300, 'x']];

        $result = app(TypingFightReplay::class)->run(['cat'], ['dog'], [], $keys, 10000);

        $this->assertSame(100 - 9 - 14, $result['hp_left']);
        $this->assertSame(3, $result['mistakes']);
    }

    public function test_keys_typed_while_stunned_do_nothing(): void
    {
        // Stunned at 300 ms until 3100 ms: "cat" typed at 400–600 ms does nothing, at 3200–3400 ms it hits
        $stunned = [[100, 'x'], [200, 'x'], [300, 'x'], [400, 'c'], [500, 'a'], [600, 't']];
        $after = [[100, 'x'], [200, 'x'], [300, 'x'], [3200, 'c'], [3300, 'a'], [3400, 't']];

        $during = app(TypingFightReplay::class)->run(['cat'], ['dog'], [], $stunned, 10000);
        $this->assertSame(0, $during['words_typed']);
        $this->assertSame(100, $during['opponent_hp_left']);

        $later = app(TypingFightReplay::class)->run(['cat'], ['dog'], [], $after, 10000);
        $this->assertSame(1, $later['words_typed']);
        $this->assertSame(93, $later['opponent_hp_left']);
    }

    public function test_a_right_letter_starts_the_count_again(): void
    {
        // x, x, c (right), x, x: never 3 wrong in a row → only −3 a wrong letter
        $keys = [[100, 'x'], [200, 'x'], [300, 'c'], [400, 'x'], [500, 'x']];

        $result = app(TypingFightReplay::class)->run(['cat'], ['dog'], [], $keys, 10000);

        $this->assertSame(100 - 12, $result['hp_left']);
    }

    public function test_the_student_cannot_type_during_their_own_ultimate(): void
    {
        // cat, dog, sun clean → the ultimate at 900 ms; "map" typed at 1000–1200 ms does nothing
        $keys = [...$this->keys(['cat', 'dog', 'sun']), [1000, 'm'], [1100, 'a'], [1200, 'p']];

        $result = app(TypingFightReplay::class)->run(['cat', 'dog', 'sun', 'map'], ['ab'], [], $keys, 10000);

        $this->assertSame(3, $result['words_typed']);
        $this->assertSame(100 - 7 - 7 - 14, $result['opponent_hp_left']);
    }

    public function test_the_computer_waits_during_its_own_ultimate(): void
    {
        // Its ultimate at 300 ms; without the pause it would finish "ab" at 1100 ms
        $keys = [[100, 'x'], [200, 'x'], [300, 'x']];

        $result = app(TypingFightReplay::class)->run(['cat'], ['ab'], [[1000, 1], [1100, 1]], $keys, 3500);

        $this->assertSame(100 - 9 - 12, $result['hp_left']); // 3 wrong letters + the ultimate (2 × 6), no "ab"
    }
}
