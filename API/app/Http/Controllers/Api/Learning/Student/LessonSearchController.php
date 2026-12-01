<?php

namespace App\Http\Controllers\Api\Learning\Student;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Http\Requests\Learning\Student\SearchLessonsRequest;
use App\Models\Learning\Lesson;
use App\Services\Learning\StudentProgress;
use Illuminate\Http\JsonResponse;

/**
 * Search in the Learn tab (T92): published lessons of every level by title or summary,
 * optionally of one skill, each with ✓ done and the best quiz score. `more` = there are more
 * than shown (type more words to find it).
 */
class LessonSearchController extends Controller
{
    use ApiResponses;

    private const LIMIT = 30;

    public function __invoke(SearchLessonsRequest $request, StudentProgress $progress): JsonResponse
    {
        $lessons = $progress->search($request->user(), trim($request->validated('search')), $request->validated('skill'), self::LIMIT);

        return $this->ok([
            'lessons' => $lessons->take(self::LIMIT)->map(fn (Lesson $lesson) => [
                'id' => $lesson->id,
                'slug' => $lesson->slug,
                'skill' => $lesson->skill,
                'title_en' => $lesson->title_en,
                'title_km' => $lesson->title_km,
                'level' => $lesson->course?->level?->only(['id', 'code']),
                'completed_at' => $lesson->completed_at,
                'best_percent' => $lesson->best_percent,
            ])->values(),
            'more' => $lessons->count() > self::LIMIT,
        ]);
    }
}
