<?php

namespace App\Http\Requests\Learning\Student;

use App\Models\Learning\Question;
use App\Models\Learning\Quiz;
use App\Services\Learning\AnswerChecker;
use App\Services\Learning\QuizChecks;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * A student checks one quiz answer before submitting (T89): { question_id, answer }.
 * `answer` is an option id, a typed text, or a list of words (word order) — like SubmitQuizRequest,
 * but it may not be empty (there is nothing to check).
 * The quiz must be open, "check each answer" must be on, and the question must be in this quiz.
 */
class CheckQuizAnswerRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        abort_unless($this->route('quiz')?->isOpen(), 404);
        abort_unless(app(QuizChecks::class)->isOn(), 403, 'Checking each answer is turned off.');
    }

    public function rules(): array
    {
        return [
            'question_id' => ['required', 'integer'],
            'answer' => ['required'],
            'answer.*' => ['string', 'max:255'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return; // fix the basic shape first
            }

            $question = $this->question();

            if (! $question) {
                $validator->errors()->add('question_id', 'This question is not in this quiz.');
            } elseif (! app(AnswerChecker::class)->fits($question, $this->input('answer'))) {
                $validator->errors()->add('answer', 'This answer is not valid.');
            }
        });
    }

    /** The quiz from the URL, with its questions and options. */
    public function quiz(): Quiz
    {
        return $this->route('quiz')->loadMissing('questions.options');
    }

    /** The question being checked (null = not in this quiz). */
    public function question(): ?Question
    {
        return $this->quiz()->questions->firstWhere('id', (int) $this->input('question_id'));
    }
}
