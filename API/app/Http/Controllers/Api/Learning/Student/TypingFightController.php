<?php

namespace App\Http\Controllers\Api\Learning\Student;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Http\Requests\Learning\Student\TypingFightAnswerRequest;
use App\Http\Requests\Learning\Student\TypingFightFinishRequest;
use App\Http\Requests\Learning\Student\TypingFightStartRequest;
use App\Models\Learning\TypingFightGame;
use App\Services\Learning\TypingFight;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Typing Fight game against the computer (T79, T80, T85).
 * - show:   the choose screen — topics, settings, my best speed and wins
 * - start:  a new game — the words of the topic (or Mixed) and every move of the computer
 *           (decided and saved on the server); kind "paragraph" (T86): one paragraph of the topic;
 *           kind "question" (T87): questions with 3 answers each (the right ones stay on the server)
 * - answer: Question mode — one answer, checked at once; the last one ends the game and gives the result
 * - finish: the keys I typed → Laravel replays the fight, saves and returns the result
 */
class TypingFightController extends Controller
{
    use ApiResponses;

    public function __construct(private readonly TypingFight $game) {}

    public function show(Request $request): JsonResponse
    {
        $this->abortWhenOff();

        return $this->ok([
            ...$this->game->chooseScreen(),
            'best' => $this->game->best($request->user()),
        ]);
    }

    public function start(TypingFightStartRequest $request): JsonResponse
    {
        $this->abortWhenOff();
        $speed = $request->validated('speed');
        $game = $this->game->start($request->user(), $request->topic(), $speed, $request->kind());
        $round = $game->only(['kind', 'round_seconds', 'words', 'paragraph', 'questions', 'cpu_words', 'cpu_events']);

        return $this->ok([
            'id' => $game->id,
            'topic' => $game->game_topic_id,
            ...$this->game->roundForBrowser($round, $speed),
        ], code: 201);
    }

    public function answer(TypingFightAnswerRequest $request, TypingFightGame $game): JsonResponse
    {
        return $this->ok($this->game->answer($game, (int) $request->validated('index'), $request->validated('answer')));
    }

    public function finish(TypingFightFinishRequest $request, TypingFightGame $game): JsonResponse
    {
        return $this->ok($this->game->finish($game, $request->keys()));
    }

    private function abortWhenOff(): void
    {
        abort_unless($this->game->isOn(), 404, 'The Typing Fight game is off.');
    }
}
