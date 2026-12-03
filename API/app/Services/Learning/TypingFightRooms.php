<?php

namespace App\Services\Learning;

use App\Events\FightRoomUpdated;
use App\Models\Learning\FightRoom;
use App\Models\Learning\GameTopic;
use App\Models\Learning\TypingFightGame;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Typing Fight with a friend (T82). Laravel is the judge:
 * - a room: the host makes it, shares the 6-letter code, the friend joins; both press Ready
 * - the fight starts after a 3-2-1 countdown with the same words for both players
 * - each finished word is sent with its keys; Laravel checks it, works out the damage
 *   (same rules as against the computer, TypingFightReplay) and changes the health of both
 *   players under a row lock, so two words at the same time never mix
 * - a super combo (3 clean words) is an ultimate: it pauses the fight for both players for
 *   TypingFightReplay::ULTIMATE_MS — their browsers stop the typing, and a word finished during the
 *   pause does no damage
 * - knock-out, time up (more health wins) or a player gone for 15 seconds ends the fight;
 *   the result is saved for both players (typing_fight_games, mode friend) and counts for the streak
 * Every change is sent to both players at once through Reverb (FightRoomUpdated). If Reverb is
 * not running, the game still works: the browser also asks for the room every few seconds.
 */
class TypingFightRooms
{
    private const CODE_LETTERS = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789'; // no 0/O, 1/I/L

    public const COUNTDOWN_MS = 3000;

    public const AWAY_MS = 15000;

    /** A word that reaches the server this little before the pause ends still counts (slow internet). */
    public const PAUSE_GRACE_MS = 300;

    public function __construct(private readonly TypingFight $game) {}

    // ── The room ──

    /** A new room; topic = the words of its fights (null = Mixed, all topics). */
    public function create(User $host, ?GameTopic $topic): FightRoom
    {
        $room = FightRoom::create([
            'code' => $this->newCode(),
            'host_id' => $host->id,
            'game_topic_id' => $topic?->id,
            'status' => 'waiting',
            'state' => $this->freshState(),
            'expires_at' => $this->closesAt(),
        ]);

        return $room;
    }

    public function join(FightRoom $room, User $user): FightRoom
    {
        if ($room->hasPlayer($user)) {
            return $room;
        }

        return $this->change($room, function (FightRoom $room, array &$state) use ($user) {
            abort_unless($room->isOpen() && $room->status === 'waiting', 410, 'This room is closed. Ask your friend for a new code.');
            abort_if($room->guest_id !== null, 409, 'This room is full.');

            $room->guest_id = $user->id;
            $state['guest'] = $this->newPlayer();
            $state['guest']['seen_at'] = $this->nowMs();

            return true;
        });
    }

    /** I am ready. When both players are ready, the fight starts after the countdown. */
    public function ready(FightRoom $room, User $user): FightRoom
    {
        return $this->change($room, function (FightRoom $room, array &$state) use ($user) {
            abort_unless($room->status === 'waiting', 409, 'The fight has already started.');
            // The host left (or the room ran out of time): no fight against nobody
            abort_unless($room->isOpen() && empty($state['closed']), 410, 'This room is closed. Ask your friend for a new code.');
            abort_if($room->guest_id === null, 422, 'Wait for your friend to join.');

            $state[$room->sideOf($user)]['ready'] = true;
            if ($state['host']['ready'] && $state['guest']['ready']) {
                $this->startRound($room, $state);
            }

            return true;
        });
    }

    public function rematch(FightRoom $room): FightRoom
    {
        return $this->change($room, function (FightRoom $room, array &$state) {
            abort_unless($room->status === 'finished', 409, 'The fight is not finished.');
            abort_if($room->guest_id === null, 410, 'Your friend has left the room.');

            $room->fill(['status' => 'waiting', 'winner_id' => null, 'knock_out' => false, 'expires_at' => $this->closesAt()]);
            foreach (FightRoom::SIDES as $side) {
                $state[$side] = $this->newPlayer();
                $state[$side]['seen_at'] = $this->nowMs();
            }
            $state['last_hit'] = null;
            $state['results'] = null;
            $state['left'] = null;

            return true;
        });
    }

    /** I leave the room. During a fight, the other player wins. */
    public function leave(FightRoom $room, User $user): FightRoom
    {
        return $this->change($room, function (FightRoom $room, array &$state) use ($user) {
            $side = $room->sideOf($user);
            $other = FightRoom::otherSide($side);

            if ($room->status === 'playing') {
                $this->finish($room, $state, $room->playerId($other), knockOut: false, left: $side);
            }

            if ($side === 'guest') {
                // The friend leaves: the host can wait for someone else (a finished fight keeps its result)
                $room->guest_id = null;
                if ($room->status === 'waiting') {
                    $state['guest'] = $this->newPlayer();
                    $state['host']['ready'] = false;
                }
            } else {
                $room->expires_at = now(); // the host leaves: the room closes
                $state['closed'] = true;
            }

            return true;
        });
    }

    // ── The fight ──

    /**
     * One finished word: $index = which word, $keys = [[ms, letter], …] typed for it (wrong letters too).
     *
     * @param  array<int, array{0: int, 1: string}>  $keys
     */
    public function word(FightRoom $room, User $user, int $index, array $keys): FightRoom
    {
        return $this->change($room, function (FightRoom $room, array &$state) use ($user, $index, $keys) {
            abort_unless($room->status === 'playing', 409, 'The fight is not on.');
            $now = $this->nowMs();
            abort_if($now < $this->startMs($room) - 500, 422, 'The fight has not started yet.');
            if ($this->finishIfTimeUp($room, $state, $now)) {
                return true; // too late: the round is over
            }

            $side = $room->sideOf($user);
            $other = FightRoom::otherSide($side);
            $me = $state[$side];
            abort_unless($index === $me['word'], 422, 'This is not your next word.');

            $word = $room->words[$index % count($room->words)]['word'];
            [$mistakes, $complete] = $this->check($word, $keys);
            if (! $complete) {
                throw ValidationException::withMessages(['keys' => 'The word is not finished.']);
            }
            $this->refuseTooFast($word, $keys, $me['last_word_at'], $now);

            // Same rules as against the computer (TypingFightReplay)
            $damage = TypingFightReplay::damageFor($word);
            $move = strlen($word) >= 7 ? 'kick' : 'punch';
            $paused = $now + self::PAUSE_GRACE_MS < ($me['paused_until'] ?? 0);
            if ($paused) {
                $damage = 0; // finished during an ultimate (typed before the browser knew): no hit, no combo
            } else {
                $me['clean'] = $mistakes === 0 ? $me['clean'] + 1 : 0;
                if ($me['clean'] >= TypingFightReplay::COMBO) {
                    $damage *= 2;
                    $move = 'special';
                    $me['clean'] = 0;
                    $me['paused_until'] = $now + TypingFightReplay::ULTIMATE_MS;
                    $state[$other]['paused_until'] = $now + TypingFightReplay::ULTIMATE_MS;
                }
            }

            $me['hp'] = max(0, $me['hp'] - $mistakes * TypingFightReplay::MISS_DAMAGE);
            $state[$other]['hp'] = max(0, $state[$other]['hp'] - $damage);
            $me['letters'] += strlen($word);
            $me['mistakes'] += $mistakes;
            $me['words']++;
            if ($mistakes > 0 && ! in_array($word, $me['missed'], true) && count($me['missed']) < 5) {
                $me['missed'][] = $word;
            }
            $me['word']++;
            $me['last_word_at'] = $now;
            $me['seen_at'] = $now;
            $state[$side] = $me;
            $state['last_hit'] = ['by' => $user->id, 'move' => $move, 'damage' => $damage, 'mistakes' => $mistakes, 'seq' => $state['seq'] + 1];

            if ($state['host']['hp'] <= 0 || $state['guest']['hp'] <= 0) {
                $this->finish($room, $state, null, knockOut: true);
            }

            return true;
        });
    }

    /** "I am still here" (every few seconds while fighting). Also ends the round when its time is up. */
    public function ping(FightRoom $room, User $user): FightRoom
    {
        return $this->change($room, function (FightRoom $room, array &$state) use ($user) {
            $side = $room->sideOf($user);
            $state[$side]['seen_at'] = $this->nowMs();

            return $room->status === 'playing' && $this->finishIfTimeUp($room, $state, $this->nowMs());
        });
    }

    /** The round's time is up (sent by a browser when its clock reaches 0): more health wins. */
    public function timeUp(FightRoom $room): FightRoom
    {
        return $this->change($room, function (FightRoom $room, array &$state) {
            if ($room->status !== 'playing') {
                return false;
            }
            // A browser clock may be a little early
            abort_if($this->nowMs() < $this->endMs($room) - 1000, 422, 'Time is not up yet.');

            return $this->finishIfTimeUp($room, $state, $this->nowMs() + 1000);
        });
    }

    /** My friend has been gone for 15 seconds: I win. */
    public function claim(FightRoom $room, User $user): FightRoom
    {
        return $this->change($room, function (FightRoom $room, array &$state) use ($user) {
            abort_unless($room->status === 'playing', 409, 'The fight is not on.');
            $other = FightRoom::otherSide($room->sideOf($user));
            $seen = $state[$other]['seen_at'] ?? $this->startMs($room);
            abort_if($this->nowMs() - max($seen, $this->startMs($room)) < self::AWAY_MS, 422, 'Your friend is still in the fight.');

            $this->finish($room, $state, $user->id, knockOut: false, left: $other);

            return true;
        });
    }

    // ── What the players see ──

    /** The room as both players may see it (also sent live). */
    public function view(FightRoom $room): array
    {
        $room->loadMissing('host:id,name_en,name_kh', 'guest:id,name_en,name_kh', 'topic:id,name_en,name_km,icon');
        $state = $room->state ?? $this->freshState();
        $player = fn (string $side, ?User $user) => $user ? [
            'id' => $user->id,
            'name' => $user->name_en ?: (string) $user->name_kh,
            'ready' => $state[$side]['ready'],
            'hp' => $state[$side]['hp'],
            'word' => $state[$side]['word'],
            'clean' => $state[$side]['clean'],
        ] : null;

        return [
            'code' => $room->code,
            'status' => $room->status,
            'open' => $room->isOpen() && empty($state['closed']),
            'topic' => $room->topic?->only(['id', 'name_en', 'name_km', 'icon']), // null = Mixed
            'round_seconds' => $room->round_seconds,
            'started_at' => $room->started_at ? $this->startMs($room) : null,
            'server_now' => $this->nowMs(),
            'words' => $room->status === 'waiting' ? [] : ($room->words ?? []),
            'players' => ['host' => $player('host', $room->host), 'guest' => $player('guest', $room->guest)],
            'winner_id' => $room->winner_id,
            'knock_out' => $room->knock_out,
            'left' => $state['left'] ?? null,
            'last_hit' => $state['last_hit'] ?? null,
            'results' => $state['results'] ?? null,
            'seq' => $state['seq'],
        ];
    }

    // ── Inside ──

    /**
     * Change a room under a row lock; send it to both players when something changed.
     *
     * @param  Closure(FightRoom, array &$state): bool  $change
     */
    private function change(FightRoom $room, Closure $change): FightRoom
    {
        $changed = false;
        $fresh = DB::transaction(function () use ($room, $change, &$changed) {
            $fresh = FightRoom::whereKey($room->id)->lockForUpdate()->firstOrFail();
            $state = $fresh->state ?? $this->freshState();
            $changed = $change($fresh, $state);
            if ($changed) {
                $state['seq']++;
            }
            $fresh->state = $state;
            $fresh->save();

            return $fresh;
        });

        if ($changed) {
            $this->send($fresh);
        }

        return $fresh;
    }

    /** Send the room to both players. If Reverb is down, the game goes on (the browsers ask every few seconds). */
    private function send(FightRoom $room): void
    {
        try {
            event(new FightRoomUpdated($room));
        } catch (Throwable $e) {
            report($e);
        }
    }

    private function startRound(FightRoom $room, array &$state): void
    {
        $room->fill([
            'status' => 'playing',
            // A topic turned off since the room was made: Mixed
            'words' => $this->game->words($room->topic?->is_active ? $room->topic : null, $room->words[0]['word'] ?? null)->all(),
            'round_seconds' => $this->game->roundSeconds(),
            'started_at' => now()->addMilliseconds(self::COUNTDOWN_MS),
            'finished_at' => null,
            'winner_id' => null,
            'knock_out' => false,
        ]);
        foreach (FightRoom::SIDES as $side) {
            $state[$side] = $this->newPlayer();
            $state[$side]['seen_at'] = $this->nowMs();
        }
        $state['last_hit'] = null;
        $state['results'] = null;
        $state['left'] = null;
    }

    private function finishIfTimeUp(FightRoom $room, array &$state, int $now): bool
    {
        if ($room->status !== 'playing' || $now < $this->endMs($room)) {
            return false;
        }
        $this->finish($room, $state, null, knockOut: false);

        return true;
    }

    /** End the fight: the winner (null = more health wins, same health = draw), save both results. */
    private function finish(FightRoom $room, array &$state, ?int $winnerId, bool $knockOut, ?string $left = null): void
    {
        if ($winnerId === null) {
            $host = $state['host']['hp'];
            $guest = $state['guest']['hp'];
            $winnerId = $host === $guest ? null : ($host > $guest ? $room->host_id : $room->guest_id);
        }

        $seconds = max(1, min($room->round_seconds, (int) round(($this->nowMs() - $this->startMs($room)) / 1000)));
        $room->fill(['status' => 'finished', 'finished_at' => now(), 'winner_id' => $winnerId, 'knock_out' => $knockOut]);
        $state['left'] = $left;

        $results = [];
        foreach (FightRoom::SIDES as $side) {
            $me = $state[$side];
            $typed = $me['letters'] + $me['mistakes'];
            $results[$side] = [
                'result' => $winnerId === null ? 'draw' : ($winnerId === $room->playerId($side) ? 'win' : 'lose'),
                'seconds' => $seconds,
                'wpm' => (int) round($me['letters'] / 5 / ($seconds / 60)),
                'accuracy' => $typed ? (int) round($me['letters'] / $typed * 100) : 0,
                'words' => $me['words'],
                'mistakes' => $me['mistakes'],
                'hp_left' => $me['hp'],
                'missed' => collect($room->words)->whereIn('word', $me['missed'])->values()->all(),
            ];
        }
        $state['results'] = $results;

        foreach (FightRoom::SIDES as $side) {
            $other = FightRoom::otherSide($side);
            $result = $results[$side];
            TypingFightGame::create([
                'user_id' => $room->playerId($side),
                'mode' => 'friend',
                'opponent_id' => $room->playerId($other),
                'game_topic_id' => $room->game_topic_id,
                'round_seconds' => $room->round_seconds,
                'words' => $room->words,
                'started_at' => $room->started_at,
                'finished_at' => now(),
                'result' => $result['result'],
                'knock_out' => $knockOut,
                'seconds' => $seconds,
                'words_typed' => $result['words'],
                'letters_right' => $state[$side]['letters'],
                'mistakes' => $result['mistakes'],
                'accuracy' => $result['accuracy'],
                'wpm' => $result['wpm'],
                'hp_left' => $result['hp_left'],
                'opponent_hp_left' => $state[$other]['hp'],
            ]);
        }
    }

    /**
     * Play the keys on the word: [wrong letters, finished?]. A wrong letter does not move on.
     *
     * @param  array<int, array{0: int, 1: string}>  $keys
     * @return array{0: int, 1: bool}
     */
    private function check(string $word, array $keys): array
    {
        $letter = 0;
        $mistakes = 0;
        foreach ($keys as [, $key]) {
            if ($letter >= strlen($word)) {
                return [$mistakes, false]; // keys after the end of the word
            }
            if ($key === $word[$letter]) {
                $letter++;
            } else {
                $mistakes++;
            }
        }

        return [$mistakes, $letter === strlen($word)];
    }

    /** A script, not a person: refused (the keys' own times, and the time between two words on the server). */
    private function refuseTooFast(string $word, array $keys, ?int $lastWordAt, int $now): void
    {
        $minMs = (int) config('learning.typing_fight.min_ms_per_letter');
        $letters = strlen($word);
        $typedIn = end($keys)[0] - $keys[0][0];
        $sinceLastWord = $lastWordAt === null ? PHP_INT_MAX : $now - $lastWordAt;

        if ($letters >= 3 && ($typedIn < ($letters - 1) * $minMs || $sinceLastWord < ($letters - 1) * $minMs / 2)) {
            throw ValidationException::withMessages(['keys' => 'This word was typed too fast to be real.']);
        }
    }

    private function freshState(): array
    {
        return ['seq' => 0, 'host' => $this->newPlayer(), 'guest' => $this->newPlayer(), 'last_hit' => null, 'results' => null, 'left' => null];
    }

    /** One player's part of the fight. */
    private function newPlayer(): array
    {
        return [
            'ready' => false,
            'hp' => TypingFightReplay::MAX_HP,
            'word' => 0,       // index of the next word to type
            'clean' => 0,      // words in a row with no wrong letter
            'letters' => 0,    // letters typed right
            'mistakes' => 0,   // wrong letters
            'words' => 0,      // words finished
            'missed' => [],    // words with a wrong letter (to learn)
            'seen_at' => null, // ms: the last sign of life
            'last_word_at' => null,
            'paused_until' => 0, // ms: an ultimate is on until then — a word finished meanwhile does no damage
        ];
    }

    private function newCode(): string
    {
        do {
            $code = '';
            for ($i = 0; $i < 6; $i++) {
                $code .= self::CODE_LETTERS[random_int(0, strlen(self::CODE_LETTERS) - 1)];
            }
        } while (FightRoom::where('code', $code)->exists());

        return $code;
    }

    private function closesAt()
    {
        return now()->addMinutes((int) config('learning.typing_fight.room_minutes'));
    }

    private function nowMs(): int
    {
        return now()->getTimestampMs();
    }

    private function startMs(FightRoom $room): int
    {
        return $room->started_at->getTimestampMs();
    }

    private function endMs(FightRoom $room): int
    {
        return $this->startMs($room) + $room->round_seconds * 1000;
    }
}
