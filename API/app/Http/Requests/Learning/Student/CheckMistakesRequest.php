<?php

namespace App\Http\Requests\Learning\Student;

use App\Services\Learning\AnswerChecker;
use App\Services\Learning\MistakeBook;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * A student sends a "Practice my mistakes" round: answers = [{ question_id, answer }].
 * `answer` is an option id, a typed text, or a list of words (word order).
 * An empty answer is allowed: it counts as wrong.
 *
 * Every question must be one of the student's own mistakes (in a visible lesson),
 * and a picked option must be one of that question's options.
 */
class CheckMistakesRequest extends FormRequest
{
    private ?Collection $mistakes = null;

    public function rules(): array
    {
        return [
            'answers' => ['required', 'array', 'max:'.config('learning.mistakes.per_round')],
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

            $mistakes = $this->mistakes()->keyBy('question_id');

            foreach ($this->input('answers') as $index => $row) {
                $mistake = $mistakes->get($row['question_id']);

                if (! $mistake) {
                    $validator->errors()->add("answers.{$index}.question_id", 'This question is not in your mistakes.');
                } elseif (! app(AnswerChecker::class)->fits($mistake->question, $row['answer'] ?? null)) {
                    $validator->errors()->add("answers.{$index}.answer", 'This answer is not valid.');
                }
            }
        });
    }

    /** The student's mistakes for the sent questions (with question, options and lesson), in the order sent. */
    public function mistakes(): Collection
    {
        return $this->mistakes ??= app(MistakeBook::class)->find(
            $this->user(),
            collect($this->input('answers'))->pluck('question_id')->map(fn ($id) => (int) $id)->all(),
        );
    }

    /** question_id => answer */
    public function answers(): array
    {
        return collect($this->validated('answers'))->pluck('answer', 'question_id')->all();
    }
}
