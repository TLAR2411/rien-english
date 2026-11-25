<?php

namespace App\Http\Controllers\Api\Learning\Site;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Http\Requests\Learning\Student\TypingFightStartRequest;
use App\Http\Requests\Learning\Student\TypingFightWordsRequest;
use App\Models\Learning\Level;
use App\Services\Learning\TypingFight;
use Illuminate\Http\JsonResponse;

/**
 * Typing Fight for visitors, no login (T83): play against the computer to try the game.
 * Nothing is saved — no game row, no score, no streak (scores need login, PLAN.md golden rules).
 * Logged-in students use the student API, where the result is worked out and saved (T80).
 */
class TypingFightController extends Controller
{
    use ApiResponses;

    public function __construct(private readonly TypingFight $game) {}

    /** The choose screen: levels and settings. */
    public function show(TypingFightWordsRequest $request): JsonResponse
    {
        $this->abortWhenOff();
        $levels = Level::query()->ordered()->get(['code', 'name', 'name_km']);

        return $this->ok([
            'level' => $request->validated('level') ?? $levels->first()?->code,
            'levels' => $levels,
            'round_seconds' => $this->game->roundSeconds(),
            'cpu_wpm' => $this->game->cpuWordsPerMinute(),
        ]);
    }

    /** A new round: the words and the computer's moves (not saved). */
    public function start(TypingFightStartRequest $request): JsonResponse
    {
        $this->abortWhenOff();
        $code = $request->validated('level');
        $level = $code ? Level::where('code', $code)->first() : Level::query()->ordered()->first();
        abort_unless($level, 404);

        $round = $this->game->newRound($level, $request->validated('speed'));

        return $this->ok([
            'level' => $level->code,
            'round_seconds' => $round['round_seconds'],
            'words' => $round['words'],
            'cpu' => ['words' => $round['cpu_words'], 'moves' => $round['cpu_events']],
        ]);
    }

    private function abortWhenOff(): void
    {
        abort_unless($this->game->isOn(), 404, 'The Typing Fight game is off.');
    }
}
