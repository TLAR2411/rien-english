<?php

namespace App\Http\Controllers\Api\Learning\Student;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Http\Requests\Learning\Student\CheckQuizAnswerRequest;
use App\Http\Requests\Learning\Student\SubmitQuizRequest;
use App\Http\Resources\Learning\Student\QuestionResultResource;
use App\Http\Resources\Learning\Student\QuizResultResource;
use App\Http\Resources\Learning\Student\StudentQuizResource;
use App\Models\Learning\Lesson;
use App\Models\Learning\Question;
use App\Models\Learning\Quiz;
use App\Models\Learning\QuizAnswerCheck;
use App\Services\Learning\LessonCompletion;
use App\Services\Learning\QuizChecks;
use App\Services\Learning\QuizGrader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Taking a quiz (logged-in students). The questions go to the browser WITHOUT
 * the correct answers; answers are graded here, on the server.
 * A passed quiz marks its lesson done (`completion` in the reply).
 * T89: each answer can be checked right away (check); the first check of a question is locked.
 */
class QuizController extends Controller
{
    use ApiResponses;

    /**
     * The quiz of a lesson, by the lesson's slug: questions + options, no answers.
     * `check_each`: the student may check each answer (Admin → Settings). `checks`: the answers
     * already checked in this try (with their result), so a reload does not reset them.
     */
    public function show(Request $request, Lesson $lesson, QuizChecks $checks): JsonResponse
    {
        $quiz = $this->openQuiz($lesson->quiz);
        $questions = $quiz->questions->keyBy('id');

        return $this->ok([
            ...(new StudentQuizResource($quiz))->resolve(),
            'lesson' => $lesson->only(['id', 'slug', 'skill', 'title_en', 'title_km']),
            'check_each' => $checks->isOn(),
            'checks' => $checks->forQuiz($request->user(), $quiz)
                ->map(fn (QuizAnswerCheck $check) => $this->checkResult($questions->get($check->question_id), $check, $request))
                ->values(),
        ]);
    }

    /**
     * Check one answer now (T89): right or wrong, the correct answer and the explanation.
     * The first check of a question counts; checking it again returns the first answer.
     */
    public function check(CheckQuizAnswerRequest $request, Quiz $quiz, QuizChecks $checks): JsonResponse
    {
        $question = $request->question();
        $check = $checks->check($request->user(), $question, $request->input('answer'));

        return $this->ok($this->checkResult($question, $check, $request));
    }

    /**
     * Grade the answers, save the attempt, return the result with the correct answers.
     * SubmitQuizRequest already checked the quiz is open and every answer belongs to it
     * (and loaded its lesson, questions and options).
     */
    public function submit(SubmitQuizRequest $request, Quiz $quiz, QuizGrader $grader, LessonCompletion $completion): JsonResponse
    {
        $attempt = $grader->submit($request->user(), $quiz, $request->answers(), $request->validated('started_at'));

        // Passing the quiz finishes the lesson (T50): no "Mark as completed" button
        $done = $attempt->passed ? $completion->complete($request->user(), $quiz->lesson) : null;

        // No message: the page shows the result itself (no "Saved" pop-up)
        return $this->ok([
            ...(new QuizResultResource($attempt->load('answers')->setRelation('quiz', $quiz)))->resolve(),
            'completion' => $done,
        ], code: 201);
    }

    private function checkResult(Question $question, QuizAnswerCheck $check, Request $request): array
    {
        return (new QuestionResultResource($question, $check->answer, $check->is_correct))->resolve($request);
    }

    /** Only quizzes of visible (published) lessons that have questions. */
    private function openQuiz(?Quiz $quiz): Quiz
    {
        abort_if(! $quiz?->isOpen(), 404);

        return $quiz->load(['lesson', 'questions.options']);
    }
}
