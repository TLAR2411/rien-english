<?php

namespace App\Http\Controllers\Api\Learning\Student;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Http\Resources\Learning\Student\CertificateResource;
use App\Models\Learning\Lesson;
use App\Services\Learning\CertificateIssuer;
use App\Services\Learning\Motivation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** "Mark as completed" on a lesson page (logged-in students only). */
class LessonProgressController extends Controller
{
    use ApiResponses;

    /**
     * Marks the lesson done. Doing it again keeps the first date.
     * Also returns the new streak, and a badge / certificates earned by this lesson (to celebrate).
     */
    public function complete(Request $request, Lesson $lesson, Motivation $motivation, CertificateIssuer $certificates): JsonResponse
    {
        abort_unless(Lesson::visible()->whereKey($lesson->id)->exists(), 404);

        $student = $request->user();
        $progress = $student->lessonProgress()->firstOrCreate(
            ['lesson_id' => $lesson->id],
            ['completed_at' => now()],
        );
        $isNew = $progress->wasRecentlyCreated;

        return $this->ok([
            'completed_at' => $progress->completed_at,
            'streak' => $motivation->streak($student)['current'],
            'new_badge' => $isNew ? $motivation->badgeJustEarned($student) : null,
            'new_certificates' => $isNew ? CertificateResource::collection($certificates->issueEarned($student)) : [],
        ]);
    }
}
