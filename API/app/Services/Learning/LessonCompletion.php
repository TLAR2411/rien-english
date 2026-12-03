<?php

namespace App\Services\Learning;

use App\Http\Resources\Learning\Student\CertificateResource;
use App\Models\Learning\Lesson;
use App\Models\User;

/**
 * Marks a lesson done for a student — the one place for it (T50).
 * It happens by itself when the student finishes the lesson's practice:
 * the quiz is passed, a writing is sent, or (vocabulary without a quiz)
 * the matching game is checked. Lessons with nothing to practise use
 * "Finish lesson" (POST student/lessons/{lesson}/complete).
 * Doing it again keeps the first date.
 */
class LessonCompletion
{
    public function __construct(
        private readonly Motivation $motivation,
        private readonly CertificateIssuer $certificates,
        private readonly WordMatchGame $matching,
    ) {}

    /**
     * Saves the lesson as done. new_badge / new_certificates: earned by this lesson
     * (to celebrate), only the first time.
     *
     * @return array{completed_at: mixed, is_new: bool, streak: int, new_badge: ?int, new_certificates: mixed}
     */
    public function complete(User $student, Lesson $lesson): array
    {
        $progress = $student->lessonProgress()->firstOrCreate(
            ['lesson_id' => $lesson->id],
            ['completed_at' => now()],
        );
        $isNew = $progress->wasRecentlyCreated;

        return [
            'completed_at' => $progress->completed_at,
            'is_new' => $isNew,
            'streak' => $this->motivation->streak($student)['current'],
            'new_badge' => $isNew ? $this->motivation->badgeJustEarned($student) : null,
            'new_certificates' => $isNew ? CertificateResource::collection($this->certificates->issueEarned($student)) : [],
        ];
    }

    /**
     * "Finish lesson" is only for a lesson with nothing to practise (the same rule as the
     * lesson page): no open quiz, not a writing lesson, no matching game. Else the practice
     * itself finishes the lesson, so the quiz cannot be skipped.
     */
    public function finishesByHand(Lesson $lesson): bool
    {
        return ! $lesson->quiz?->isOpen()
            && ! $lesson->acceptsWriting()
            && ! $this->matching->isOpen($lesson);
    }

    /** The matching game finishes a vocabulary lesson only when the lesson has no open quiz (else the quiz does). */
    public function finishesWithMatching(Lesson $lesson): bool
    {
        return ! $lesson->quiz?->isOpen();
    }
}
