<?php

namespace App\Http\Controllers\Api\Learning\Student;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Http\Requests\Learning\Student\CheckMistakesRequest;
use App\Http\Resources\Learning\Student\QuestionResultResource;
use App\Http\Resources\Learning\Student\StudentQuestionResource;
use App\Models\Learning\Question;
use App\Models\Learning\StudentMistake;
use App\Services\Learning\MistakeBook;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * "Practice my mistakes" (T69): a short round of the quiz questions the student got wrong.
 * The questions go to the browser WITHOUT the correct answers; answers are checked here.
 */
class MistakeController extends Controller
{
    use ApiResponses;

    /** How many mistakes are left, and the next round (questions without answers). */
    public function show(Request $request, MistakeBook $book): JsonResponse
    {
        $student = $request->user();

        return $this->ok([
            'count' => $book->count($student),
            'questions' => $book->round($student)->map(fn (StudentMistake $mistake) => [
                ...(new StudentQuestionResource($mistake->question))->resolve($request),
                'lesson' => $this->lesson($mistake->question),
            ]),
        ]);
    }

    /** Check a round: right answers leave the list. Returns the correct answers and how many are left. */
    public function check(CheckMistakesRequest $request, MistakeBook $book): JsonResponse
    {
        $student = $request->user();
        $results = $book->check($student, $request->mistakes(), $request->answers());

        return $this->ok([
            'score' => $results->where('is_correct', true)->count(),
            'total' => $results->count(),
            'left' => $book->count($student),
            'questions' => $results->map(fn (array $result) => [
                ...(new QuestionResultResource($result['question'], $result['answer'], $result['is_correct']))->resolve($request),
                'lesson' => $this->lesson($result['question']),
            ]),
        ], code: 201);
    }

    /** The lesson a question comes from (to go back and read it). */
    private function lesson(Question $question): ?array
    {
        return $question->quiz->lesson?->only(['id', 'slug', 'title_en', 'title_km']);
    }
}
