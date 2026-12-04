<?php

namespace App\Http\Controllers\Api\Learning\Student;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Http\Requests\Learning\Student\SpeakSentenceRequest;
use App\Models\Learning\SpeakingSentence;
use App\Services\Learning\Speaking\SpeakingFailed;
use App\Services\Learning\Speaking\SpeakingPractice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Speaking practice (T97): hear a sentence, record it, get a score for each word.
 * Laravel sends the recording to the scoring service (Azure) and saves the result.
 */
class SpeakingController extends Controller
{
    use ApiResponses;

    public function __construct(private readonly SpeakingPractice $speaking) {}

    /**
     * ?level=A1 → { ready, not_ready_reason, is_sample, levels, level, sentences, tries_left_today }
     * ready false: students can still listen (the page says why they cannot record).
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate(['level' => ['nullable', 'string', 'max:5']]);
        $student = $request->user();
        $levels = $this->speaking->levels();
        $level = $this->speaking->chooseLevel($levels, $student, $request->query('level'));
        $reason = SpeakingPractice::notReadyReason();

        return $this->ok([
            'ready' => $reason === null,
            'not_ready_reason' => $reason,
            'is_sample' => SpeakingPractice::isSample(),
            'levels' => $levels,
            'level' => $level,
            'sentences' => $level ? $this->speaking->sentences($level, $student) : [],
            'tries_left_today' => $this->speaking->triesLeftToday($student),
        ]);
    }

    /** Score one recording → { score, accuracy, fluency, completeness, words, best_score, … } */
    public function store(SpeakSentenceRequest $request, SpeakingSentence $sentence): JsonResponse
    {
        abort_unless($sentence->is_active, 404);
        $student = $request->user();

        if ($reason = SpeakingPractice::notReadyReason()) {
            return response()->json(['status' => false, 'reason' => $reason, 'message' => 'Speaking practice is not switched on yet.'], 503);
        }
        if ($this->speaking->triesLeftToday($student) === 0) {
            return response()->json(['status' => false, 'reason' => 'daily_limit', 'message' => 'You practised a lot today. Come back tomorrow!'], 429);
        }

        try {
            return $this->ok($this->speaking->record($student, $sentence, $request->wav()), code: 201);
        } catch (SpeakingFailed $e) {
            if ($e->reason !== SpeakingFailed::NOT_HEARD) {
                report($e);
            }

            return match ($e->reason) {
                SpeakingFailed::NOT_HEARD => response()->json(['status' => false, 'reason' => $e->reason, 'message' => 'We could not hear you. Speak a little louder and try again.'], 422),
                SpeakingFailed::NOT_SET_UP => response()->json(['status' => false, 'reason' => $e->reason, 'message' => 'Speaking practice is not switched on yet.'], 503),
                default => response()->json(['status' => false, 'reason' => $e->reason, 'message' => 'The scoring service is busy. Please try again in a minute.'], 503),
            };
        }
    }
}
