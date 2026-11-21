<?php

namespace App\Http\Requests\Learning\Student;

use App\Models\Learning\SavedWord;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * "I knew it" / "I forgot" for one word in the daily review (T71): { knew: true|false }.
 * The word must be in the student's own My words (visible lesson) — else 404 —
 * and due today (answering twice does not push it further away).
 */
class ReviewWordRequest extends FormRequest
{
    private ?SavedWord $savedWord = null;

    protected function prepareForValidation(): void
    {
        $this->savedWord = $this->user()->savedWords()->visible()
            ->where('lesson_word_id', $this->route('word')->id)
            ->first();

        abort_unless($this->savedWord, 404);
    }

    public function rules(): array
    {
        return [
            'knew' => ['required', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($this->savedWord->due_at?->isAfter(today())) {
                $validator->errors()->add('knew', 'This word is not due for review yet.');
            }
        });
    }

    public function savedWord(): SavedWord
    {
        return $this->savedWord;
    }

    public function knew(): bool
    {
        return $this->boolean('knew');
    }
}
