<?php

namespace App\Services\Learning;

use App\Models\Core\Setting;
use App\Models\Learning\LessonWord;
use App\Models\Learning\Level;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Typing Fight game (T79): the words to type and the game settings.
 *
 * Words come from published lessons of one level: plain words only (a–z, 2–12 letters),
 * each word once, in a random order, with the Khmer meaning. When a level has too few
 * lesson words, the built-in list (config learning.typing_fight.fallback_words) fills the rest.
 *
 * Admin → Settings: on / off, round seconds, computer speed (config holds the defaults).
 */
class TypingFight
{
    private const SPEEDS = ['easy', 'normal', 'hard'];

    /** Admin → Settings: is the game on for students? */
    public function isOn(): bool
    {
        $value = $this->setting('typing_fight_enabled');

        return $value === null ? (bool) config('learning.typing_fight.defaults.enabled') : in_array($value, ['1', 'true'], true);
    }

    /** Admin → Settings: seconds in one round (kept inside the allowed range). */
    public function roundSeconds(): int
    {
        $value = (int) ($this->setting('typing_fight_round_seconds') ?? config('learning.typing_fight.defaults.round_seconds'));

        return max(config('learning.typing_fight.round_seconds_min'), min(config('learning.typing_fight.round_seconds_max'), $value));
    }

    /**
     * Admin → Settings: computer speed in words a minute.
     *
     * @return array{easy: int, normal: int, hard: int}
     */
    public function cpuWordsPerMinute(): array
    {
        $speeds = [];
        foreach (self::SPEEDS as $speed) {
            $value = (int) ($this->setting("typing_fight_cpu_{$speed}_wpm") ?? config("learning.typing_fight.defaults.cpu_wpm.{$speed}"));
            $speeds[$speed] = max(5, min(150, $value));
        }

        return $speeds;
    }

    /**
     * Words for one game at a level.
     *
     * @return Collection<int, array{word: string, meaning_km: ?string, meaning_en: ?string}>
     */
    public function words(Level $level): Collection
    {
        $size = (int) config('learning.typing_fight.words_per_game');

        $words = LessonWord::query()
            ->whereHas('lesson', fn (Builder $lesson) => $lesson->visible()
                ->whereHas('course', fn (Builder $course) => $course->where('level_id', $level->id)))
            ->get(['word', 'meaning_km', 'meaning_en'])
            ->map(fn (LessonWord $w) => [
                'word' => mb_strtolower(trim($w->word)),
                'meaning_km' => $w->meaning_km,
                'meaning_en' => $w->meaning_en,
            ])
            ->filter(fn (array $w) => $this->isPlainWord($w['word']))
            ->unique('word')
            ->shuffle()
            ->take($size)
            ->values();

        if ($words->count() < (int) config('learning.typing_fight.min_lesson_words')) {
            $words = $words->concat($this->fallbackWords($words->pluck('word')->all(), $size - $words->count()));
        }

        return $words->values();
    }

    /** One word a student can type with the game keyboard: letters a–z only, 2–12 letters. */
    public function isPlainWord(string $word): bool
    {
        return (bool) preg_match(config('learning.typing_fight.word_pattern'), $word);
    }

    /** @return Collection<int, array{word: string, meaning_km: string, meaning_en: null}> */
    private function fallbackWords(array $skip, int $count): Collection
    {
        return collect(config('learning.typing_fight.fallback_words'))
            ->map(fn (string $km, string $word) => ['word' => $word, 'meaning_km' => $km, 'meaning_en' => null])
            ->reject(fn (array $w) => in_array($w['word'], $skip, true))
            ->shuffle()
            ->take(max(0, $count))
            ->values();
    }

    private function setting(string $key): ?string
    {
        return Setting::where('key', $key)->value('value');
    }
}
