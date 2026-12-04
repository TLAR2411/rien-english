<?php

namespace App\Http\Controllers\Api\Learning\Student;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Http\Requests\Learning\Student\SubmitPlacementRequest;
use App\Http\Resources\Learning\Student\PlacementResultResource;
use App\Http\Resources\Learning\Student\StudentQuestionResource;
use App\Services\Learning\PlacementTest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Placement test (T38): questions go to the browser WITHOUT the correct answers;
 * answers are graded here and the suggested level is saved as the student's level.
 */
class PlacementController extends Controller
{
    use ApiResponses;

    /** The questions (no answers) and the student's last result (null = never taken). */
    public function show(Request $request, PlacementTest $test): JsonResponse
    {
        $questions = $test->questions();
        abort_if($questions->isEmpty(), 404);

        $last = $request->user()->placementResults()->with('level')->latest('id')->first();

        return $this->ok([
            'questions' => StudentQuestionResource::collection($questions),
            'result' => $last ? new PlacementResultResource($last) : null,
        ]);
    }

    public function submit(SubmitPlacementRequest $request, PlacementTest $test): JsonResponse
    {
        abort_if($test->questions()->isEmpty(), 404);

        $result = $test->submit($request->user(), $request->answers());

        return $this->ok(new PlacementResultResource($result->load('level')), code: 201);
    }
}
