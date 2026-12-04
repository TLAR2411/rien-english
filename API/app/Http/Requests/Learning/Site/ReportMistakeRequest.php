<?php

namespace App\Http\Requests\Learning\Site;

use App\Enums\ReportReason;
use App\Models\Learning\Lesson;
use App\Models\Learning\Question;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Report a mistake: about a lesson (lesson_id) or one quiz question (question_id).
 * Only published (visible) lessons and their questions can be reported.
 * "Something else" needs a message, so we know what to look at.
 */
class ReportMistakeRequest extends FormRequest
{
    private ?Question $question = null;

    public function rules(): array
    {
        return [
            'lesson_id' => ['required_without:question_id', 'nullable', 'integer'],
            'question_id' => ['nullable', 'integer'],
            'reason' => ['required', Rule::enum(ReportReason::class)],
            'message' => [
                Rule::requiredIf($this->input('reason') === ReportReason::Other->value),
                'nullable', 'string', 'max:'.config('learning.reports.message_max_length'),
            ],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            if ($this->filled('question_id')) {
                $this->question = Question::with('quiz:id,lesson_id')->find($this->integer('question_id'));
                if (! $this->question || ! $this->isVisible($this->question->quiz->lesson_id)) {
                    $validator->errors()->add('question_id', 'This question cannot be reported.');
                }
            } elseif (! $this->isVisible($this->integer('lesson_id'))) {
                $validator->errors()->add('lesson_id', 'This lesson cannot be reported.');
            }
        });
    }

    /** The lesson the report is about (a question's lesson when a question is reported). */
    public function lessonId(): int
    {
        return $this->question?->quiz->lesson_id ?? $this->integer('lesson_id');
    }

    public function questionId(): ?int
    {
        return $this->question?->id;
    }

    private function isVisible(int $lessonId): bool
    {
        return Lesson::visible()->whereKey($lessonId)->exists();
    }
}
