<?php

namespace App\Http\Requests\Learning\Student;

use App\Models\Learning\PlacementQuestion;
use App\Services\Learning\AnswerChecker;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * A student sends their placement test answers: answers = [{ question_id, answer }].
 * Same answer shapes as a lesson quiz. An empty answer is allowed: it counts as wrong.
 * Every answer must belong to the test (a picked option must be one of that question's options).
 */
class SubmitPlacementRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'answers' => ['present', 'array', 'max:200'],
            'answers.*.question_id' => ['required', 'integer', 'distinct'],
            'answers.*.answer' => ['nullable'],
            'answers.*.answer.*' => ['string', 'max:255'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return; // fix the basic shape first
            }

            $questions = PlacementQuestion::with('options')
                ->whereIn('id', collect($this->input('answers'))->pluck('question_id'))
                ->get()
                ->keyBy('id');
            $checker = app(AnswerChecker::class);

            foreach ($this->input('answers') as $index => $row) {
                $question = $questions->get($row['question_id']);

                if (! $question) {
                    $validator->errors()->add("answers.{$index}.question_id", 'This question is not in the placement test.');
                } elseif (! $checker->fits($question, $row['answer'] ?? null)) {
                    $validator->errors()->add("answers.{$index}.answer", 'This answer is not valid.');
                }
            }
        });
    }

    /** question_id => answer */
    public function answers(): array
    {
        return collect($this->validated('answers'))->pluck('answer', 'question_id')->all();
    }
}
