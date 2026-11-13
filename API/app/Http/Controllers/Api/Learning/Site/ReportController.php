<?php

namespace App\Http\Controllers\Api\Learning\Site;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Http\Requests\Learning\Site\ReportMistakeRequest;
use App\Models\Learning\MistakeReport;
use Illuminate\Http\JsonResponse;

/** "Report a mistake" (T40): anyone reading a lesson can send one; logged-in users are saved as the sender. */
class ReportController extends Controller
{
    use ApiResponses;

    public function store(ReportMistakeRequest $request): JsonResponse
    {
        MistakeReport::create([
            'user_id' => $request->user('api')?->id,
            'lesson_id' => $request->lessonId(),
            'question_id' => $request->questionId(),
            'reason' => $request->validated('reason'),
            'message' => $request->validated('message'),
        ]);

        return $this->created(null, 'Thank you! We will check it.');
    }
}
