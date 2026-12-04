<?php

namespace App\Services\Learning;

/**
 * Typing Fight judge for "Paragraph" mode (T86): replays the keys typed for one paragraph.
 * The computer does not type here; it only hits the student for every wrong key.
 *
 * - The student types the paragraph exactly as it is shown (typedText: one space between words):
 *   capital letters must be capital ("F", not "f") and punctuation . , ! ? ' " : ; - must be typed too.
 *   A space is sent as "_" (Laravel trims plain spaces).
 * - Both fighters start with 100 HP.
 * - A word typed to its last key ("farmer," ends with the comma) → the computer loses its share of 100 HP
 *   (by keys, spaces not counted), so the
 *   whole paragraph typed = 100 = knock-out: the student wins.
 * - A wrong key → the student loses `hit` HP (Easy / Normal / Hard) and must type the right one.
 * - Student HP 0 → the computer wins by knock-out. Time up before the end → the computer wins.
 * The same rules are in WEB/src/composables/games/useParagraphFight.js (to show the fight live).
 */
class TypingFightParagraphReplay
{
    public const KIND = 'paragraph';

    public const SPACE = '_';

    /** The keys a paragraph can have, besides the letters a–z, A–Z and space (the game keyboard). */
    public const PUNCTUATION = '.,!?\'":;-';

    /**
     * What the student types for a paragraph: the paragraph with one space between words.
     * Curly quotes become plain ones (’ → '), and anything the game keyboard cannot type is left out.
     */
    public static function typedText(string $paragraph): string
    {
        $text = strtr($paragraph, ['’' => "'", '‘' => "'", '“' => '"', '”' => '"']);
        $text = preg_replace('/[^A-Za-z\s'.preg_quote(self::PUNCTUATION, '/').']/', '', $text);

        return trim(preg_replace('/\s+/', ' ', $text));
    }

    /** The plain word, to find its meaning: "Farmer," → "farmer". */
    public static function plainWord(string $word): string
    {
        return strtolower(preg_replace('/[^A-Za-z]/', '', $word));
    }

    /**
     * @param  string  $text  the typed text (typedText)
     * @param  array<int, array{0: int, 1: string}>  $keys  [ms, a letter, a punctuation key or "_"] typed by the student, in time order
     * @param  int  $hit  HP the student loses for a wrong key
     * @return array{result: string, knock_out: bool, end_ms: int, words_typed: int, letters_right: int, mistakes: int,
     *               hp_left: int, opponent_hp_left: int, missed: array<int, string>, finished_words: array<int, array{0: int, 1: int, 2: int}>}
     */
    public function run(string $text, array $keys, int $roundMs, int $hit): array
    {
        $you = TypingFightReplay::MAX_HP;
        $cpu = TypingFightReplay::MAX_HP;
        $length = strlen($text);
        $letters = strlen(str_replace(' ', '', $text));

        $pos = 0;
        $lettersDone = 0;
        $wordStart = null;
        $stats = ['words_typed' => 0, 'letters_right' => 0, 'mistakes' => 0];
        $missed = [];
        $finishedWords = []; // [first key ms, last key ms, letters] of every word typed to the end

        $endMs = $roundMs;
        $knockOut = false;

        usort($keys, fn ($a, $b) => (int) $a[0] <=> (int) $b[0]);

        foreach ($keys as [$ms, $key]) {
            $ms = (int) $ms;
            if ($ms >= $roundMs || $pos >= $length) {
                break;
            }
            $key = $key === self::SPACE ? ' ' : $key;
            if ($text[$pos] !== ' ') {
                $wordStart ??= $ms;
            }

            if ($key === $text[$pos]) {
                $stats['letters_right']++;
                if ($key !== ' ') {
                    $lettersDone++;
                }
                $pos++;
                // The last key of a word: a punch worth the word's share of 100 HP
                if ($key !== ' ' && ($pos === $length || $text[$pos] === ' ')) {
                    $cpu = TypingFightReplay::MAX_HP - self::share($lettersDone, $letters);
                    $stats['words_typed']++;
                    $word = self::wordEndingAt($text, $pos);
                    $finishedWords[] = [$wordStart, $ms, strlen($word)];
                    $wordStart = null;
                }
            } else {
                $you -= $hit;
                $stats['mistakes']++;
                $word = self::plainWord(self::wordAt($text, $pos));
                if ($word !== '') {
                    $missed[$word] = true;
                }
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
            // Only typing the whole paragraph (the computer at 0 HP) wins
            'result' => $cpu <= 0 && $you > 0 ? 'win' : 'lose',
            'knock_out' => $knockOut,
            'end_ms' => $endMs,
            ...$stats,
            'hp_left' => $you,
            'opponent_hp_left' => $cpu,
            'missed' => array_map('strval', array_keys($missed)),
            'finished_words' => $finishedWords,
        ];
    }

    /** HP taken from the computer after $done of $all letters: 100 at the very end. */
    public static function share(int $done, int $all): int
    {
        return $all > 0 ? (int) round(TypingFightReplay::MAX_HP * $done / $all) : 0;
    }

    /** The word the student is at (on a space: the word just typed, its end was missed). */
    private static function wordAt(string $text, int $pos): string
    {
        if ($text[$pos] === ' ') {
            return self::wordEndingAt($text, $pos);
        }
        $end = strpos($text, ' ', $pos);

        return self::wordEndingAt($text, $end === false ? strlen($text) : $end);
    }

    /** The word whose last letter is just before $pos. */
    private static function wordEndingAt(string $text, int $pos): string
    {
        $space = strrpos(substr($text, 0, $pos), ' ');
        $start = $space === false ? 0 : $space + 1;

        return substr($text, $start, $pos - $start);
    }
}
