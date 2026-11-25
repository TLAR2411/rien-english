<?php

namespace App\Http\Controllers\Api\Learning\Student;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Http\Requests\Learning\Student\TypingFightFinishRequest;
use App\Http\Requests\Learning\Student\TypingFightStartRequest;
use App\Http\Requests\Learning\Student\TypingFightWordsRequest;
use App\Models\Learning\Level;
use App\Models\Learning\TypingFightGame;
use App\Models\User;
use App\Services\Learning\TypingFight;
use Illuminate\Http\JsonResponse;

/**
 * Typing Fight game against the computer (T79, T80).
 * - show:   the choose screen — levels, settings, my best speed and wins
 * - start:  a new game — the words and every move of the computer (decided and saved on the server)
 * - finish: the keys I typed → Laravel replays the fight, saves and returns the result
 */
class TypingFightController extends Controller
{
    use ApiResponses;

    public function __construct(private readonly TypingFight $game) {}

    public function show(TypingFightWordsRequest $request): JsonResponse
    {
        $this->abortWhenOff();
        $levels = $this->levels();

        return $this->ok([
            'level' => $this->levelFor($request->user(), $request->validated('level'))->code,
            'levels' => $levels->map->only(['code', 'name', 'name_km'])->values(),
            'round_seconds' => $this->game->roundSeconds(),
            'cpu_wpm' => $this->game->cpuWordsPerMinute(),
            'best' => $this->game->best($request->user()),
        ]);
    }

    public function start(TypingFightStartRequest $request): JsonResponse
    {
        $this->abortWhenOff();
        $game = $this->game->start(
            $request->user(),
            $this->levelFor($request->user(), $request->validated('level')),
            $request->validated('speed'),
        );

        return $this->ok([
            'id' => $game->id,
            'level' => $game->level?->code,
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

    private function levels()
    {
        return Level::query()->ordered()->get(['id', 'code', 'name', 'name_km']);
    }

    /** The chosen level, or the student's own level, or the first level. */
    private function levelFor(User $student, ?string $code): Level
    {
        $levels = $this->levels();
        $level = $code
            ? $levels->firstWhere('code', $code)
            : ($levels->firstWhere('id', $student->level_id) ?? $levels->first());
        abort_unless($level, 404);

        return $level;
    }
}
