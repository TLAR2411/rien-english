<?php

namespace App\Http\Controllers\Api\Learning\Student;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Http\Requests\Learning\Student\PathRequest;
use App\Models\Learning\Lesson;
use App\Services\Learning\StudentProgress;
use Illuminate\Http\JsonResponse;

/**
 * The Learn tab: one level's lessons as a path (done ✓, current ▶, then the rest).
 * ?level=A2 shows another level; without it, the student's own level.
 */
class PathController extends Controller
{
    use ApiResponses;

    public function __invoke(PathRequest $request, StudentProgress $progress): JsonResponse
    {
        $path = $progress->path($request->user(), $request->validated('level'));

        if (! $path) {
            return $this->ok(['levels' => [], 'level' => null, 'lessons' => [], 'done' => 0, 'total' => 0]);
        }

        return $this->ok([
            'levels' => $path['levels']->map(fn ($level) => [
                ...$level->only(['id', 'code', 'name', 'name_km']),
                'lessons_count' => $level->lessons_count,
            ]),
            'level' => $path['level']->only(['id', 'code', 'name', 'name_km']),
            'lessons' => $path['lessons']->map(fn (Lesson $lesson) => [
                'id' => $lesson->id,
                'slug' => $lesson->slug,
                'skill' => $lesson->skill,
                'title_en' => $lesson->title_en,
                'title_km' => $lesson->title_km,
                'summary' => $lesson->summary,
                'has_quiz' => (bool) $lesson->quiz_exists,
                'state' => $lesson->state,
                'completed_at' => $lesson->completed_at,
                'best_percent' => $lesson->best_percent,
                'passed' => $lesson->passed,
            ]),
            'done' => $path['done'],
            'total' => $path['total'],
        ]);
    }
}
