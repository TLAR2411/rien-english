<?php

namespace App\Http\Controllers\Api\Learning\Student;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Http\Requests\Learning\Student\FightRoomWordRequest;
use App\Http\Requests\Learning\Student\TypingFightWordsRequest;
use App\Models\Learning\FightRoom;
use App\Models\Learning\Level;
use App\Models\User;
use App\Services\Learning\TypingFight;
use App\Services\Learning\TypingFightRooms;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Typing Fight with a friend (T82): make a room, join it with the code, press Ready,
 * send each finished word, rematch, leave. Laravel is the judge (TypingFightRooms);
 * every change is also sent live to both players (Reverb). Only the room's two players
 * may see or change it (anyone else: 404).
 */
class FightRoomController extends Controller
{
    use ApiResponses;

    public function __construct(
        private readonly TypingFightRooms $rooms,
        private readonly TypingFight $game,
    ) {}

    /** Make a room (level = the words; empty = my level). */
    public function store(TypingFightWordsRequest $request): JsonResponse
    {
        $this->abortWhenOff();
        $user = $request->user();
        $code = $request->validated('level');
        $levels = Level::query()->ordered()->get(['id', 'code']);
        $level = $code ? $levels->firstWhere('code', $code) : ($levels->firstWhere('id', $user->level_id) ?? $levels->first());
        abort_unless($level, 404);

        return $this->ok($this->forPlayer($this->rooms->create($user, $level), $user), code: 201);
    }

    public function show(Request $request, FightRoom $room): JsonResponse
    {
        $this->abortUnlessPlayer($room, $request->user());

        return $this->ok($this->forPlayer($room, $request->user()));
    }

    /** Join a friend's room with the code. */
    public function join(Request $request, FightRoom $room): JsonResponse
    {
        $this->abortWhenOff();

        return $this->ok($this->forPlayer($this->rooms->join($room, $request->user()), $request->user()));
    }

    public function ready(Request $request, FightRoom $room): JsonResponse
    {
        $this->abortUnlessPlayer($room, $request->user());

        return $this->ok($this->forPlayer($this->rooms->ready($room, $request->user()), $request->user()));
    }

    public function word(FightRoomWordRequest $request, FightRoom $room): JsonResponse
    {
        $this->abortUnlessPlayer($room, $request->user());
        $room = $this->rooms->word($room, $request->user(), (int) $request->validated('index'), $request->keys());

        return $this->ok($this->forPlayer($room, $request->user()));
    }

    public function ping(Request $request, FightRoom $room): JsonResponse
    {
        $this->abortUnlessPlayer($room, $request->user());

        return $this->ok($this->forPlayer($this->rooms->ping($room, $request->user()), $request->user()));
    }

    public function timeUp(Request $request, FightRoom $room): JsonResponse
    {
        $this->abortUnlessPlayer($room, $request->user());

        return $this->ok($this->forPlayer($this->rooms->timeUp($room), $request->user()));
    }

    public function claim(Request $request, FightRoom $room): JsonResponse
    {
        $this->abortUnlessPlayer($room, $request->user());

        return $this->ok($this->forPlayer($this->rooms->claim($room, $request->user()), $request->user()));
    }

    public function rematch(Request $request, FightRoom $room): JsonResponse
    {
        $this->abortUnlessPlayer($room, $request->user());

        return $this->ok($this->forPlayer($this->rooms->rematch($room), $request->user()));
    }

    public function leave(Request $request, FightRoom $room): JsonResponse
    {
        $this->abortUnlessPlayer($room, $request->user());

        return $this->ok($this->forPlayer($this->rooms->leave($room, $request->user()), $request->user()));
    }

    /** The room + which side I am + (after the fight) my best speed and wins. */
    private function forPlayer(FightRoom $room, User $user): array
    {
        return [
            ...$this->rooms->view($room),
            'you' => $room->sideOf($user),
            'best' => $room->status === 'finished' ? $this->game->best($user) : null,
        ];
    }

    private function abortUnlessPlayer(FightRoom $room, User $user): void
    {
        abort_unless($room->hasPlayer($user), 404);
    }

    private function abortWhenOff(): void
    {
        abort_unless($this->game->isOn(), 404, 'The Typing Fight game is off.');
    }
}
