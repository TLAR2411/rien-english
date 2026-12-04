<?php

namespace App\Http\Requests\Learning\Student;

use Illuminate\Foundation\Http\FormRequest;

/** The Learn tab: optionally another level's path (?level=A2). */
class PathRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'level' => ['nullable', 'string', 'max:10', 'exists:levels,code'],
        ];
    }
}
