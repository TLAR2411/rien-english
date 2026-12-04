<?php

namespace App\Http\Controllers\Api\Learning\Site;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Http\Requests\Learning\Student\TypingFightGuestAnswerRequest;
use App\Http\Requests\Learning\Student\TypingFightStartRequest;
use App\Services\Learning\TypingFight;
use Illuminate\Http\JsonResponse;

/**
 * Typing Fight for visitors, no login (T83, T85): play against the computer to try the game.
 * Nothing is saved — no game row, no score, no streak (scores need login, PLAN.md golden rules).
 * Logged-in students use the student API, where the result is worked out and saved (T80).
 * Question mode (T87): the right answers come sealed (encrypted) in `token`; each answer is checked here.
 */
class TypingFightController extends Controller
{
    use ApiResponses;

    public function __construct(private readonly TypingFight $game) {}

    /** The choose screen: topics and settings. */
    public function show(): JsonResponse
    {
        $this->abortWhenOff();

        return $this->ok($this->game->chooseScreen());
    }

    /** A new round: the words of the topic (or Mixed) and the computer's moves, a paragraph (T86) or questions (T87). Not saved. */
    public function start(TypingFightStartRequest $request): JsonResponse
    {
        $this->abortWhenOff();
        $topic = $request->topic();
        $speed = $request->validated('speed');
        $round = $this->game->round($request->kind(), $topic, $speed);

        return $this->ok([
            'topic' => $topic?->id,
            ...$this->game->roundForBrowser($round, $speed, sealed: true),
        ]);
    }

    /** Question mode (T87): is this answer right? → { right, answer: the right answer }. */
    public function answer(TypingFightGuestAnswerRequest $request): JsonResponse
    {
        $this->abortWhenOff();

        return $this->ok($this->game->questions->checkSealed(
            $request->validated('token'),
            (int) $request->validated('index'),
            $request->validated('answer'),
        ));
    }

    private function abortWhenOff(): void
    {
        abort_unless($this->game->isOn(), 404, 'The Typing Fight game is off.');
    }
}
