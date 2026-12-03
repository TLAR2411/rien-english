<?php

namespace App\Http\Controllers\Api\Learning\Student;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Http\Resources\Learning\Site\LessonCardResource;
use App\Models\Learning\Lesson;
use App\Services\Learning\LessonCompletion;
use App\Services\Learning\StudentProgress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** A lesson's progress for the logged-in student: finish it, and the lesson to do next. */
class LessonProgressController extends Controller
{
    use ApiResponses;

    /**
     * "Finish lesson" (a lesson with nothing to practise). Doing it again keeps the first date.
     * Also returns the new streak, and a badge / certificates earned by this lesson (to celebrate).
     */
    public function complete(Request $request, Lesson $lesson, LessonCompletion $completion): JsonResponse
    {
        abort_unless(Lesson::visible()->whereKey($lesson->id)->exists(), 404);
        abort_unless($completion->finishesByHand($lesson), 422, 'Finish the practice of this lesson first.');

        return $this->ok($completion->complete($request->user(), $lesson));
    }

    /** The lesson to do after this one (the Done step's "Next lesson"), or null when every lesson is done. */
    public function next(Request $request, Lesson $lesson, StudentProgress $progress): JsonResponse
    {
        abort_unless(Lesson::visible()->whereKey($lesson->id)->exists(), 404);

        $next = $progress->nextAfter($request->user(), $lesson);

        return $this->ok(['next_lesson' => $next ? new LessonCardResource($next) : null]);
    }
}
