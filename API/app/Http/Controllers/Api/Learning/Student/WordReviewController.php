<?php

namespace App\Http\Controllers\Api\Learning\Student;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Http\Requests\Learning\Student\ReviewWordRequest;
use App\Http\Resources\Learning\Student\SavedWordResource;
use App\Models\Learning\LessonWord;
use App\Services\Learning\WordReviewer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Daily word review (T71): the saved words due today come back as flashcards.
 * Each answer is saved at once, so leaving in the middle loses nothing.
 */
class WordReviewController extends Controller
{
    use ApiResponses;

    /** Today's words, how many are due, and (when none) the next day words come back. */
    public function show(Request $request, WordReviewer $reviewer): JsonResponse
    {
        $student = $request->user();

        return $this->ok([
            'due_count' => $reviewer->dueCount($student),
            'next_due_at' => $reviewer->nextDueDate($student),
            'words' => SavedWordResource::collection($reviewer->dueWords($student)),
        ]);
    }

    /**
     * "I knew it" / "I forgot": the word's next day, and how many are still due.
     * $word (the lesson word in the URL) is checked by ReviewWordRequest: it must be in my words.
     */
    public function answer(ReviewWordRequest $request, LessonWord $word, WordReviewer $reviewer): JsonResponse
    {
        $student = $request->user();
        $saved = $reviewer->answer($student, $request->savedWord(), $request->knew());

        return $this->ok([
            'word' => new SavedWordResource($saved->load('lessonWord.lesson')),
            'due_count' => $reviewer->dueCount($student),
        ]);
    }
}
