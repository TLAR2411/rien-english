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
 *           (decided and saved on the server); kind "paragraph" (T86): one paragraph of the topic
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
            'paragraph_hit' => $this->game->paragraphHits(),
            'best' => $this->game->best($request->user()),
        ]);
    }

    public function start(TypingFightStartRequest $request): JsonResponse
    {
        $this->abortWhenOff();
        $speed = $request->validated('speed');
        $game = $this->game->start($request->user(), $request->topic(), $speed, $request->kind());
        $round = $game->only(['kind', 'round_seconds', 'words', 'paragraph', 'cpu_words', 'cpu_events']);

        return $this->ok([
            'id' => $game->id,
            'topic' => $game->game_topic_id,
            ...$this->game->roundForBrowser($round, $speed),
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
