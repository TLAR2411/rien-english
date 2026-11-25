<?php

namespace App\Http\Requests\Learning\Student;

use App\Services\Learning\TypingFight;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Typing Fight: start a game against the computer — level (empty = the student's level) and computer speed. */
class TypingFightStartRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'level' => ['nullable', 'string', 'max:10', 'exists:levels,code'],
            'speed' => ['required', 'string', Rule::in(TypingFight::SPEEDS)],
        ];
    }
}
