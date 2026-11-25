<?php

namespace App\Http\Requests\Learning\Student;

use Illuminate\Foundation\Http\FormRequest;

/** Typing Fight: words of one level, e.g. ?level=A1 (no level → the student's own level). */
class TypingFightWordsRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'level' => ['nullable', 'string', 'max:10', 'exists:levels,code'],
        ];
    }
}
