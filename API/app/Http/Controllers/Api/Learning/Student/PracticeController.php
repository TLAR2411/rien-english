<?php

namespace App\Http\Controllers\Api\Learning\Student;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Services\Learning\MistakeBook;
use App\Services\Learning\Speaking\SpeakingPractice;
use App\Services\Learning\TypingFight;
use App\Services\Learning\WordReviewer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The Practice tab (T91): the counts shown next to each practice, so the student sees what is waiting. */
class PracticeController extends Controller
{
    use ApiResponses;

    public function __invoke(Request $request, MistakeBook $mistakes, WordReviewer $words, TypingFight $typingFight, SpeakingPractice $speaking): JsonResponse
    {
        $student = $request->user();

        return $this->ok([
            // Saved words to review today
            'words_due' => $words->dueCount($student),
            // All saved words (My words)
            'words_saved' => $words->savedCount($student),
            // Questions in "Practice my mistakes"
            'mistakes' => $mistakes->count($student),
            // Typing Fight: my best speed + wins; null = off in Admin → Settings (the row is hidden)
            'typing_fight' => $typingFight->isOn() ? $typingFight->best($student) : null,
            // Speaking practice (T97): sentences practised + my average best score
            'speaking' => $speaking->summary($student),
        ]);
    }
}
