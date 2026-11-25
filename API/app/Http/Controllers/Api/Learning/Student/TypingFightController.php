<?php

namespace App\Http\Controllers\Api\Learning\Student;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Http\Requests\Learning\Student\TypingFightWordsRequest;
use App\Models\Learning\Level;
use App\Services\Learning\TypingFight;
use Illuminate\Http\JsonResponse;

/** Typing Fight game (T79): a new game against the computer — the words to type and the settings. */
class TypingFightController extends Controller
{
    use ApiResponses;

    public function __construct(private readonly TypingFight $game) {}

    public function show(TypingFightWordsRequest $request): JsonResponse
    {
        abort_unless($this->game->isOn(), 404, 'The Typing Fight game is off.');

        $levels = Level::query()->ordered()->get(['id', 'code', 'name', 'name_km']);
        $code = $request->validated('level');
        $level = $code
            ? $levels->firstWhere('code', $code)
            : ($levels->firstWhere('id', $request->user()->level_id) ?? $levels->first());
        abort_unless($level, 404);

        return $this->ok([
            'level' => $level->code,
            'levels' => $levels->map->only(['code', 'name', 'name_km'])->values(),
            'round_seconds' => $this->game->roundSeconds(),
            'cpu_wpm' => $this->game->cpuWordsPerMinute(),
            'words' => $this->game->words($level),
        ]);
    }
}
