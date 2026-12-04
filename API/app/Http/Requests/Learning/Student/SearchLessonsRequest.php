<?php

namespace App\Http\Requests\Learning\Student;

use App\Enums\LessonSkill;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Search in the Learn tab (T92): ?search=past tense&skill=grammar (skill is optional). */
class SearchLessonsRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'search' => ['required', 'string', 'min:2', 'max:100'],
            'skill' => ['nullable', Rule::enum(LessonSkill::class)],
        ];
    }
}
