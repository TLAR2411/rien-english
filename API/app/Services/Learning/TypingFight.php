<?php

namespace App\Services\Learning;

use App\Models\Core\Setting;
use App\Models\Learning\GameTopic;
use App\Models\Learning\GameTopicParagraph;
use App\Models\Learning\GameTopicWord;
use App\Models\Learning\LessonWord;
use App\Models\Learning\TypingFightGame;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Typing Fight game (T79, T80, T85): words, settings, starting and finishing a game.
 *
 * Words come from a topic (Admin → Game topics, T84), or "Mixed": every topic that is on + the
 * words of published lessons. Plain words only (a–z, 2–12 letters), each word once, with the
 * Khmer meaning, in a new random order every round. When Mixed has too few words, the built-in
 * list (config learning.typing_fight.fallback_words) fills the rest.
 *
 * Start: the server picks the words and decides every move of the computer, and saves them.
 * Finish: the browser sends only the keys typed; TypingFightReplay works out the result.
 *
 * Paragraph mode (T86, against the computer only): one short text of the topic (Mixed: of any topic),
 * typed exactly (capitals and punctuation too). The computer does not type; a wrong key hits the
 * student (Easy / Normal / Hard = how hard).
 * The time depends on the paragraph's length. TypingFightParagraphReplay works out the result.
 *
 * Question mode (T87, against the computer only): questions of the topic with 3 answers each
 * (TypingFightQuestions). Every answer is sent and checked at once (answer); the last one ends the game.
 *
 * Admin → Settings: on / off, round seconds, computer speed, paragraph time, question time (config holds the defaults).
 */
class TypingFight
{
    public const SPEEDS = ['easy', 'normal', 'hard'];

    public const KINDS = ['words', TypingFightParagraphReplay::KIND, TypingFightQuestions::KIND];

    public function __construct(
        private readonly TypingFightReplay $replay,
        private readonly TypingFightParagraphReplay $paragraphReplay,
        public readonly TypingFightQuestions $questions,
    ) {}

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

    /** Admin → Settings: the paragraph time is enough to type it at this many words a minute (T86). */
    public function paragraphWordsPerMinute(): int
    {
        $value = (int) ($this->setting('typing_fight_paragraph_wpm') ?? config('learning.typing_fight.defaults.paragraph_wpm'));

        return max(config('learning.typing_fight.paragraph_wpm_min'), min(config('learning.typing_fight.paragraph_wpm_max'), $value));
    }

    /**
     * Paragraph mode: HP a wrong key costs, by computer strength.
     *
     * @return array{easy: int, normal: int, hard: int}
     */
    public function paragraphHits(): array
    {
        return array_map('intval', config('learning.typing_fight.paragraph_hit'));
    }

    /** Seconds to type this paragraph: its letters at the paragraph speed, + a moment to start reading. */
    public function paragraphSeconds(string $paragraph): int
    {
        $letters = strlen(TypingFightParagraphReplay::typedText($paragraph));
        $seconds = (int) ceil($letters / ($this->paragraphWordsPerMinute() * 5) * 60) + (int) config('learning.typing_fight.paragraph_extra_seconds');

        return max(config('learning.typing_fight.round_seconds_min'), min(config('learning.typing_fight.round_seconds_max'), $seconds));
    }

    /**
     * The topics students may choose (on, with enough words), in the Admin order.
     *
     * @return Collection<int, GameTopic>
     */
    public function topics(): Collection
    {
        return GameTopic::query()
            ->active()
            ->withCount(['words', 'paragraphs', 'questions'])
            ->ordered()
            ->get(['id', 'name_en', 'name_km', 'icon', 'sort_order'])
            ->filter(fn (GameTopic $topic) => $topic->words_count >= (int) config('learning.typing_fight.min_topic_words'))
            ->values();
    }

    /**
     * The topics for the choose screen: [{ id, name_en, name_km, icon, words_count, paragraphs_count, questions_count }].
     * questions_count is 0 when the topic has too few questions for Question mode (T87).
     *
     * @return array<int, array<string, mixed>>
     */
    public function topicChoices(): array
    {
        $minQuestions = (int) config('learning.typing_fight.min_topic_questions');

        return $this->topics()
            ->map(fn (GameTopic $topic) => [
                ...$topic->only(['id', 'name_en', 'name_km', 'icon', 'words_count', 'paragraphs_count']),
                'questions_count' => $topic->questions_count >= $minQuestions ? $topic->questions_count : 0,
            ])
            ->values()
            ->all();
    }

    /**
     * The choose screen's settings for every mode (students and visitors).
     *
     * @return array{topics: array, round_seconds: int, cpu_wpm: array, paragraph_hit: array, question_hit: array, question_seconds: int}
     */
    public function chooseScreen(): array
    {
        return [
            'topics' => $this->topicChoices(),
            'round_seconds' => $this->roundSeconds(),
            'cpu_wpm' => $this->cpuWordsPerMinute(),
            'paragraph_hit' => $this->paragraphHits(),
            'question_hit' => $this->questions->hits(),
            'question_seconds' => $this->questions->seconds(),
        ];
    }

    /**
     * Words for one round: a topic's words, or Mixed (null) = every topic that is on + lesson words.
     * A new random order every time; $notFirst (the word the last round started with) never starts it again.
     *
     * @return Collection<int, array{word: string, meaning_km: ?string, meaning_en: ?string}>
     */
    public function words(?GameTopic $topic, ?string $notFirst = null): Collection
    {
        $size = (int) config('learning.typing_fight.words_per_game');

        $pool = $topic
            ? $this->topicWords([$topic->id])
            : $this->topicWords($this->topics()->pluck('id')->all())->concat($this->lessonWords());

        $words = $pool
            ->map(fn ($w) => [
                'word' => mb_strtolower(trim($w->word)),
                'meaning_km' => $w->meaning_km,
                'meaning_en' => $w->meaning_en,
            ])
            ->filter(fn (array $w) => $this->isPlainWord($w['word']))
            ->unique('word')
            ->values();

        if (! $topic && $words->count() < (int) config('learning.typing_fight.min_lesson_words')) {
            $words = $words->concat($this->fallbackWords($words->pluck('word')->all(), $size - $words->count()));
        }

        $words = $words->shuffle()->take($size)->values();

        // Two rounds never start with the same word
        if ($notFirst !== null && $words->count() > 1 && $words->first()['word'] === $notFirst) {
            $words = $words->slice(1)->push($words->first())->values();
        }

        return $words;
    }

    /** @return Collection<int, GameTopicWord> */
    private function topicWords(array $topicIds): Collection
    {
        return GameTopicWord::query()->whereIn('game_topic_id', $topicIds)->get(['word', 'meaning_km', 'meaning_en']);
    }

    /** Words of published lessons (all levels), for Mixed. @return Collection<int, LessonWord> */
    private function lessonWords(): Collection
    {
        return LessonWord::query()
            ->whereHas('lesson', fn (Builder $lesson) => $lesson->visible())
            ->get(['word', 'meaning_km', 'meaning_en']);
    }

    /** One word a student can type with the game keyboard: letters a–z only, 2–12 letters. */
    public function isPlainWord(string $word): bool
    {
        return (bool) preg_match(config('learning.typing_fight.word_pattern'), $word);
    }

    /**
     * A new round against the computer: the words, and every move of the computer, are decided now.
     *
     * @return array{round_seconds: int, words: array, cpu_words: array<int, string>, cpu_events: array<int, array{0: int, 1: int}>}
     */
    public function newRound(?GameTopic $topic, string $speed, ?string $notFirst = null): array
    {
        $words = $this->words($topic, $notFirst);
        $roundSeconds = $this->roundSeconds();
        $cpuWords = $words->pluck('word')->shuffle()->values()->all();

        return [
            'round_seconds' => $roundSeconds,
            'words' => $words->all(),
            'cpu_words' => $cpuWords,
            'cpu_events' => $this->cpuMoves($cpuWords, $this->cpuWordsPerMinute()[$speed], $speed, $roundSeconds * 1000),
        ];
    }

    /**
     * A new paragraph round (T86): one paragraph of the topic (Mixed: of any topic that is on),
     * not $notText (the last one played) when there is another. The computer does not type.
     *
     * @return array{kind: string, round_seconds: int, paragraph: string, words: array, cpu_words: array, cpu_events: array}
     */
    public function newParagraphRound(?GameTopic $topic, ?string $notText = null): array
    {
        $paragraph = $this->pickParagraph($topic, $notText);

        return [
            'kind' => TypingFightParagraphReplay::KIND,
            'round_seconds' => $this->paragraphSeconds($paragraph),
            'paragraph' => $paragraph,
            'words' => [],
            'cpu_words' => [],
            'cpu_events' => [],
        ];
    }

    /** A new round of this kind ("words" | "paragraph" | "question"). */
    public function round(string $kind, ?GameTopic $topic, string $speed, ?string $notSame = null): array
    {
        return match ($kind) {
            TypingFightParagraphReplay::KIND => $this->newParagraphRound($topic, $notSame),
            TypingFightQuestions::KIND => $this->questions->newRound($topic, $notSame),
            default => ['kind' => 'words', 'paragraph' => null, ...$this->newRound($topic, $speed, $notSame)],
        };
    }

    private function pickParagraph(?GameTopic $topic, ?string $notText): string
    {
        $topicIds = $topic ? [$topic->id] : $this->topics()->pluck('id')->all();
        $texts = GameTopicParagraph::query()->whereIn('game_topic_id', $topicIds)->pluck('text');

        if ($texts->isEmpty()) {
            if ($topic) {
                throw ValidationException::withMessages(['topic' => 'This topic has no paragraphs yet. Choose another topic.']);
            }
            $texts = collect(config('learning.typing_fight.fallback_paragraphs'));
        }

        $others = $texts->reject(fn (string $text) => $text === $notText);

        return ($others->isEmpty() ? $texts : $others)->random();
    }

    /**
     * A student starts a game: the round is saved, so Laravel can work out the result at the end (T80).
     * topic = null: Mixed. kind = "words" | "paragraph" (T86) | "question" (T87). The round does not start
     * with the same word (or paragraph, or question) as the student's last game of that kind.
     */
    public function start(User $student, ?GameTopic $topic, string $speed, string $kind = 'words'): TypingFightGame
    {
        $this->forgetOldUnfinished($student);
        $last = TypingFightGame::where('user_id', $student->id)->where('kind', $kind)->latest('id')->first(['words', 'paragraph', 'questions']);
        $notSame = match ($kind) {
            TypingFightParagraphReplay::KIND => $last?->paragraph,
            TypingFightQuestions::KIND => $last?->questions[0]['question'] ?? null,
            default => $last?->words[0]['word'] ?? null,
        };

        return TypingFightGame::create([
            'user_id' => $student->id,
            'mode' => 'cpu',
            'game_topic_id' => $topic?->id,
            'speed' => $speed,
            ...$this->round($kind, $topic, $speed, $notSame),
            'started_at' => now(),
        ]);
    }

    /**
     * What the browser needs to play a round (a saved game, or a visitor's round that is not saved).
     * Question mode: the questions without their right answers; a visitor's round (`sealed`) also gets
     * the sealed right answers (token), a student's stay in the saved game.
     *
     * @param  array<string, mixed>  $round  newRound / round, or the game's attributes
     */
    public function roundForBrowser(array $round, string $speed, bool $sealed = false): array
    {
        $kind = $round['kind'] ?? 'words';
        $paragraph = $kind === TypingFightParagraphReplay::KIND;
        $browser = [
            'kind' => $kind,
            'round_seconds' => $round['round_seconds'],
            'words' => $round['words'],
            'paragraph' => $paragraph ? $round['paragraph'] : null,
            'hit' => $paragraph ? $this->paragraphHits()[$speed] : null,
            'cpu' => ['words' => $round['cpu_words'], 'moves' => $round['cpu_events']],
        ];

        return $kind === TypingFightQuestions::KIND
            ? [...$browser, ...$this->questions->forBrowser($round['questions'], $speed, $sealed)]
            : $browser;
    }

    /**
     * The computer's moves for a whole round: [ms after the start, 1 = right letter | 0 = wrong letter].
     * It types one letter at a time at its speed (±30%), sometimes a wrong letter, with short rests.
     *
     * @param  array<int, string>  $cpuWords
     * @return array<int, array{0: int, 1: int}>
     */
    public function cpuMoves(array $cpuWords, int $wpm, string $speed, int $roundMs): array
    {
        $letterMs = 60000 / (max(1, $wpm) * 5);
        $missChance = (float) config("learning.typing_fight.cpu_miss_chance.{$speed}", 0.07);
        $rest = config('learning.typing_fight.cpu_rest_ms');

        $moves = [];
        $ms = 0.0;
        $pause = $rest['start'];
        $wordIndex = 0;
        $letter = 0;

        while (true) {
            $ms += $letterMs * (0.7 + mt_rand() / mt_getrandmax() * 0.6) + $pause;
            if ($ms >= $roundMs) {
                break;
            }
            if (mt_rand() / mt_getrandmax() < $missChance) {
                $moves[] = [(int) round($ms), 0];
                $pause = $rest['after_mistake'];

                continue;
            }
            $moves[] = [(int) round($ms), 1];
            $pause = 0;
            $letter++;
            if ($letter >= strlen($cpuWords[$wordIndex % count($cpuWords)])) {
                $wordIndex++;
                $letter = 0;
                $pause = $rest['after_word'];
            }
        }

        return $moves;
    }

    /**
     * Finish a game: replay the keys with the computer's moves and save the result.
     * Question mode (T87): the answers are already saved (answer); this only ends a game that is over.
     *
     * @param  array<int, array{0: int, 1: string}>  $keys
     */
    public function finish(TypingFightGame $game, array $keys): array
    {
        if ($game->isQuestion()) {
            $replay = $this->questions->replayGame($game);
            if (! $replay['over']) {
                throw ValidationException::withMessages(['keys' => 'Answer every question first.']);
            }
        } else {
            $replay = $game->isParagraph()
                ? $this->paragraphReplay->run(
                    TypingFightParagraphReplay::typedText($game->paragraph),
                    $keys,
                    $game->round_seconds * 1000,
                    $this->paragraphHits()[$game->speed] ?? $this->paragraphHits()['normal'],
                )
                : $this->replay->run(
                    collect($game->words)->pluck('word')->all(),
                    $game->cpu_words,
                    $game->cpu_events,
                    $keys,
                    $game->round_seconds * 1000,
                );
            $this->refuseTooFast($replay['finished_words']);
        }

        $before = $this->best($game->user);

        // One finish per game, even when two requests arrive at the same time
        DB::transaction(function () use ($game, $replay) {
            $fresh = TypingFightGame::whereKey($game->id)->lockForUpdate()->first();
            abort_if($fresh->isFinished(), 409, 'This game is already finished.');
            $this->saveResult($fresh, $replay);
        });

        return $this->resultFor($game->refresh(), $replay, $before);
    }

    /**
     * Question mode (T87): the student's answer to question `index` (in order, once each). Laravel checks
     * it, saves it, and gives back if it was right and the right answer. The answer that ends the
     * fight (knock-out or the last question) also finishes the game: `result` is then the saved result.
     *
     * @return array{right: bool, answer: string, late: bool, hp: array{you: int, cpu: int}, result: ?array}
     */
    public function answer(TypingFightGame $game, int $index, ?string $answer): array
    {
        $before = $this->best($game->user);

        [$check, $replay] = DB::transaction(function () use ($game, $index, $answer) {
            $fresh = TypingFightGame::whereKey($game->id)->lockForUpdate()->first();
            abort_if($fresh->isFinished(), 409, 'This game is already finished.');
            $answers = $fresh->answers ?? [];
            if ($index !== count($answers)) {
                throw ValidationException::withMessages(['index' => 'Answer the questions in order, once each.']);
            }

            $ms = (int) $fresh->started_at->diffInMilliseconds(now(), true);
            $check = $this->questions->check($fresh, $index, $answer, $ms);
            $fresh->update(['answers' => [...$answers, ['choice' => $check['choice'], 'right' => $check['right'], 'ms' => $ms]]]);

            $replay = $this->questions->replayGame($fresh);
            if ($replay['over']) {
                $this->saveResult($fresh, $replay);
            }

            return [$check, $replay];
        });
        $game->refresh();

        return [
            'right' => $check['right'],
            'answer' => $this->questions->rightAnswer($game, $index),
            'late' => $check['late'],
            'hp' => ['you' => $replay['hp_left'], 'cpu' => $replay['opponent_hp_left']],
            'result' => $replay['over'] ? $this->resultFor($game, $replay, $before) : null,
        ];
    }

    /** Write the result of a replay into the game (inside a transaction, the row locked). */
    private function saveResult(TypingFightGame $game, array $replay): void
    {
        $seconds = max(1, (int) round($replay['end_ms'] / 1000));
        $typed = $replay['letters_right'] + $replay['mistakes'];

        $game->update([
            'finished_at' => now(),
            'result' => $replay['result'],
            'knock_out' => $replay['knock_out'],
            'seconds' => $seconds,
            'words_typed' => $replay['words_typed'],
            'letters_right' => $replay['letters_right'],
            'mistakes' => $replay['mistakes'],
            'accuracy' => $replay['accuracy'] ?? ($typed ? (int) round($replay['letters_right'] / $typed * 100) : 0),
            'wpm' => $replay['wpm'] ?? (int) round($replay['letters_right'] / 5 / ($seconds / 60)),
            'hp_left' => $replay['hp_left'],
            'opponent_hp_left' => $replay['opponent_hp_left'],
        ]);
    }

    /**
     * The result the browser shows. Question mode: `missed` = the questions answered wrong, with the right answer.
     *
     * @param  array{best_wpm: int, wins: int, games: int}  $before  the student's best before this game
     */
    private function resultFor(TypingFightGame $game, array $replay, array $before): array
    {
        $best = $this->best($game->user);

        return [
            'kind' => $game->kind,
            'result' => $game->result,
            'knock_out' => $game->knock_out,
            'seconds' => $game->seconds,
            'gap' => abs($game->hp_left - $game->opponent_hp_left),
            'wpm' => $game->wpm,
            'accuracy' => $game->accuracy,
            'words' => $game->words_typed,
            'mistakes' => $game->mistakes,
            'missed' => $game->isQuestion() ? $replay['missed'] : $this->missedWords($game, collect($replay['missed'])->take(5)->all()),
            'best' => $best,
            'new_best_wpm' => $game->wpm > 0 && $game->wpm > $before['best_wpm'],
        ];
    }

    /**
     * The words typed wrong, with their meaning (to learn them). A paragraph's words get the meaning
     * of the same word in a game topic, when there is one.
     *
     * @param  array<int, string>  $missed
     * @return array<int, array{word: string, meaning_km: ?string, meaning_en: ?string}>
     */
    private function missedWords(TypingFightGame $game, array $missed): array
    {
        $meanings = $game->isParagraph()
            ? GameTopicWord::query()->whereIn('word', $missed)->get(['word', 'meaning_km', 'meaning_en'])->keyBy('word')->map->only(['word', 'meaning_km', 'meaning_en'])
            : collect($game->words)->keyBy('word');

        return collect($missed)
            ->map(fn (string $w) => $meanings->get($w) ?? ($game->isParagraph() ? ['word' => $w, 'meaning_km' => null, 'meaning_en' => null] : null))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * The student's best speed and number of wins (finished games only).
     *
     * @return array{best_wpm: int, wins: int, games: int}
     */
    public function best(User $student): array
    {
        $row = TypingFightGame::query()
            ->where('user_id', $student->id)
            ->finished()
            ->selectRaw("COALESCE(MAX(wpm), 0) as best_wpm, COALESCE(SUM(result = 'win'), 0) as wins, COUNT(*) as games")
            ->first();

        return ['best_wpm' => (int) $row->best_wpm, 'wins' => (int) $row->wins, 'games' => (int) $row->games];
    }

    /**
     * Words typed impossibly fast (a script, not a person) → the game is not saved.
     *
     * @param  array<int, array{0: int, 1: int, 2: int}>  $finishedWords  [first key ms, last key ms, letters]
     */
    private function refuseTooFast(array $finishedWords): void
    {
        $minMs = (int) config('learning.typing_fight.min_ms_per_letter');
        foreach ($finishedWords as [$first, $last, $letters]) {
            if ($letters >= 3 && $last - $first < ($letters - 1) * $minMs) {
                throw ValidationException::withMessages(['keys' => 'These words were typed too fast to be real. The game was not saved.']);
            }
        }
    }

    /** Games started but never finished (the student left) are not kept for long. */
    private function forgetOldUnfinished(User $student): void
    {
        TypingFightGame::query()
            ->where('user_id', $student->id)
            ->whereNull('finished_at')
            ->where('started_at', '<', now()->subDays((int) config('learning.typing_fight.unfinished_days')))
            ->delete();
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
