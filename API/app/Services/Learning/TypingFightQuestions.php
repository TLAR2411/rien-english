<?php

namespace App\Services\Learning;

use App\Models\Core\Setting;
use App\Models\Learning\GameTopic;
use App\Models\Learning\GameTopicQuestion;
use App\Models\Learning\TypingFightGame;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;

/**
 * Typing Fight "Question" mode (T87), against the computer: a question of the topic with 3 answers,
 * only one is right. The student types one answer before the time is up.
 *
 * - Both fighters start with 100 HP. 10 questions a round (fewer when the topic has fewer).
 * - Right answer → the computer loses `question_damage` HP (20: 5 right answers = knock-out).
 * - Wrong answer, or time up → the student loses `hit` HP (Easy / Normal / Hard) and sees the right answer.
 * - HP 0 = knock-out. After the last question more HP wins (same HP = draw).
 * - Laravel is the judge: the right answer never goes to the browser before the student answers.
 *   A student's game keeps the questions on the server (TypingFightGame `questions`, `answers`);
 *   a visitor gets a sealed (encrypted) list of the right answers it cannot read (`token`).
 * The same rules are in WEB/src/composables/games/useQuestionFight.js (to show the fight live).
 */
class TypingFightQuestions
{
    public const KIND = 'question';

    private const MAX_HP = TypingFightReplay::MAX_HP;

    /** Admin → Settings: seconds to answer one question (kept inside the allowed range). */
    public function seconds(): int
    {
        $value = (int) (Setting::where('key', 'typing_fight_question_seconds')->value('value') ?? config('learning.typing_fight.defaults.question_seconds'));

        return max(config('learning.typing_fight.question_seconds_min'), min(config('learning.typing_fight.question_seconds_max'), $value));
    }

    /**
     * HP a wrong answer costs, by computer strength.
     *
     * @return array{easy: int, normal: int, hard: int}
     */
    public function hits(): array
    {
        return array_map('intval', config('learning.typing_fight.question_hit'));
    }

    /** HP a right answer takes from the computer. */
    public function damage(): int
    {
        return (int) config('learning.typing_fight.question_damage');
    }

    /** An answer as it is compared: small letters, plain ', one space between words. */
    public static function normalize(?string $answer): string
    {
        $text = strtr((string) $answer, ['’' => "'", '‘' => "'"]);

        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $text)));
    }

    /**
     * A new round: questions of the topic (Mixed: of every topic that is on), each with its 3 answers
     * in a new order. Not $notFirst (the question the last round started with) first.
     *
     * @return array{kind: string, round_seconds: int, questions: array, words: array, paragraph: null, cpu_words: array, cpu_events: array}
     */
    public function newRound(?GameTopic $topic, ?string $notFirst = null): array
    {
        $size = (int) config('learning.typing_fight.questions_per_game');
        $pool = $this->pool($topic);

        if (! $topic && $pool->count() < $size) {
            $pool = $pool->concat($this->fallback()->reject(fn (array $q) => $pool->contains('question', $q['question'])));
        }

        $questions = $pool->shuffle()->take($size)->values();
        if ($notFirst !== null && $questions->count() > 1 && $questions->first()['question'] === $notFirst) {
            $questions = $questions->slice(1)->push($questions->first())->values();
        }

        return [
            'kind' => self::KIND,
            'round_seconds' => $this->seconds(),
            'questions' => $questions->map(fn (array $q) => $this->mixAnswers($q))->all(),
            'words' => [],
            'paragraph' => null,
            'cpu_words' => [],
            'cpu_events' => [],
        ];
    }

    /**
     * The questions to pick from: [{ question, answers: [right, wrong, wrong] }].
     *
     * @return Collection<int, array{question: string, answers: array<int, string>}>
     */
    private function pool(?GameTopic $topic): Collection
    {
        $topicIds = $topic ? [$topic->id] : GameTopic::query()->active()->pluck('id')->all();
        $pool = GameTopicQuestion::query()
            ->whereIn('game_topic_id', $topicIds)
            ->get()
            ->map(fn (GameTopicQuestion $q) => ['question' => $q->question, 'answers' => $q->answers()])
            ->unique('question')
            ->values();

        if ($topic && $pool->count() < (int) config('learning.typing_fight.min_topic_questions')) {
            throw ValidationException::withMessages(['topic' => 'This topic does not have enough questions yet. Choose another topic.']);
        }

        return $pool;
    }

    /** @return Collection<int, array{question: string, answers: array<int, string>}> */
    private function fallback(): Collection
    {
        return collect(config('learning.typing_fight.fallback_questions'))
            ->map(fn (array $q) => ['question' => $q[0], 'answers' => array_slice($q, 1, 3)]);
    }

    /**
     * The 3 answers in a new order, and where the right one is now.
     *
     * @param  array{question: string, answers: array<int, string>}  $question  the right answer first
     * @return array{question: string, answers: array<int, string>, right: int}
     */
    private function mixAnswers(array $question): array
    {
        $order = [0, 1, 2];
        shuffle($order);

        return [
            'question' => $question['question'],
            'answers' => array_map(fn (int $i) => $question['answers'][$i], $order),
            'right' => array_search(0, $order, true),
        ];
    }

    /**
     * What the browser may see: the questions and their answers, never which answer is right.
     * A visitor (no saved game) also gets `token`: the right answers sealed with the app key.
     *
     * @param  array<int, array{question: string, answers: array<int, string>, right: int}>  $questions
     */
    public function forBrowser(array $questions, string $speed, bool $sealed = false): array
    {
        return [
            'questions' => array_map(fn (array $q) => ['question' => $q['question'], 'answers' => $q['answers']], $questions),
            'hit' => $this->hits()[$speed] ?? $this->hits()['normal'],
            'damage' => $this->damage(),
            'token' => $sealed ? Crypt::encryptString(json_encode(array_map(fn (array $q) => $q['answers'][$q['right']], $questions))) : null,
        ];
    }

    /**
     * A visitor's answer to question `index` of a sealed round.
     *
     * @return array{right: bool, answer: string}
     */
    public function checkSealed(string $token, int $index, ?string $answer): array
    {
        try {
            $rights = json_decode(Crypt::decryptString($token), true, flags: JSON_THROW_ON_ERROR);
        } catch (DecryptException|\JsonException) {
            throw ValidationException::withMessages(['token' => 'This game could not be read. Start a new fight.']);
        }
        if (! is_array($rights) || ! isset($rights[$index]) || ! is_string($rights[$index])) {
            throw ValidationException::withMessages(['index' => 'This question is not in the game.']);
        }

        return ['right' => $answer !== null && self::normalize($answer) === self::normalize($rights[$index]), 'answer' => $rights[$index]];
    }

    /**
     * A student's answer to question `index` of a saved game, `ms` after the game started.
     * Too late (the question time + a little, after the last answer) counts as time up.
     * An answer that is none of the 3 answers counts as wrong.
     *
     * @return array{choice: ?int, right: bool, ms: int, late: bool}
     */
    public function check(TypingFightGame $game, int $index, ?string $answer, int $ms): array
    {
        $question = $game->questions[$index];
        $previous = $index > 0 ? (int) ($game->answers[$index - 1]['ms'] ?? 0) : 0;
        $late = $ms > $previous + $game->round_seconds * 1000 + (int) config('learning.typing_fight.answer_slack_ms');

        $choice = null;
        if (! $late && $answer !== null) {
            $found = array_search(self::normalize($answer), array_map([self::class, 'normalize'], $question['answers']), true);
            $choice = $found === false ? null : $found;
        }

        return ['choice' => $choice, 'right' => $choice === $question['right'], 'ms' => $ms, 'late' => $late];
    }

    /** The right answer of question `index`. */
    public function rightAnswer(TypingFightGame $game, int $index): string
    {
        $question = $game->questions[$index];

        return $question['answers'][$question['right']];
    }

    /**
     * Replay the answers of a game: health, the result, and the questions answered wrong.
     * over = a knock-out, or every question answered.
     *
     * @param  array<int, array{question: string, answers: array<int, string>, right: int}>  $questions
     * @param  array<int, array{choice: ?int, right: bool, ms: int}>  $answers
     */
    public function replay(array $questions, array $answers, int $hit): array
    {
        $you = self::MAX_HP;
        $cpu = self::MAX_HP;
        $right = 0;
        $played = 0;
        $letters = 0;
        $endMs = 0;
        $missed = [];

        foreach ($answers as $i => $answer) {
            if ($you <= 0 || $cpu <= 0 || ! isset($questions[$i])) {
                break;
            }
            $question = $questions[$i];
            $rightAnswer = $question['answers'][$question['right']];
            $played++;
            $endMs = (int) $answer['ms'];

            if ($answer['right']) {
                $right++;
                $letters += strlen($rightAnswer);
                $cpu = max(0, $cpu - $this->damage());
            } else {
                $you = max(0, $you - $hit);
                $missed[] = [
                    'question' => $question['question'],
                    'answer' => $rightAnswer,
                    'chosen' => $answer['choice'] === null ? null : $question['answers'][$answer['choice']],
                ];
            }
        }

        $knockOut = $you <= 0 || $cpu <= 0;

        return [
            'over' => $knockOut || $played >= count($questions),
            'result' => match (true) {
                $cpu <= 0 => 'win',
                $you <= 0 => 'lose',
                $you > $cpu => 'win',
                $you < $cpu => 'lose',
                default => 'draw',
            },
            'knock_out' => $knockOut,
            'end_ms' => $endMs,
            'words_typed' => $right,
            'letters_right' => $letters,
            'mistakes' => $played - $right,
            'accuracy' => $played ? (int) round($right / $played * 100) : 0,
            'wpm' => 0,
            'hp_left' => $you,
            'opponent_hp_left' => $cpu,
            'missed' => $missed,
        ];
    }

    /** Replay a saved game. */
    public function replayGame(TypingFightGame $game): array
    {
        return $this->replay($game->questions ?? [], $game->answers ?? [], $this->hits()[$game->speed] ?? $this->hits()['normal']);
    }
}
