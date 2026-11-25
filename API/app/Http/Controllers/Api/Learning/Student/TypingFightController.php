<?php

namespace App\Http\Controllers\Api\Learning\Student;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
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
 *           (decided and saved on the server)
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
            'topics' => $this->game->topicChoices(),
            'round_seconds' => $this->game->roundSeconds(),
            'cpu_wpm' => $this->game->cpuWordsPerMinute(),
            'best' => $this->game->best($request->user()),
        ]);
    }

    public function start(TypingFightStartRequest $request): JsonResponse
    {
        $this->abortWhenOff();
        $game = $this->game->start($request->user(), $request->topic(), $request->validated('speed'));

        return $this->ok([
            'id' => $game->id,
            'topic' => $game->game_topic_id,
            'round_seconds' => $game->round_seconds,
            'words' => $game->words,
            'cpu' => ['words' => $game->cpu_words, 'moves' => $game->cpu_events],
        ], code: 201);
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
