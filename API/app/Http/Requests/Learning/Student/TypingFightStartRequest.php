<?php

namespace App\Http\Requests\Learning\Student;

use App\Services\Learning\TypingFight;
use Illuminate\Validation\Rule;

/** Typing Fight: start a game against the computer — the topic (empty = Mixed) and the computer speed. */
class TypingFightStartRequest extends TypingFightTopicRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'speed' => ['required', 'string', Rule::in(TypingFight::SPEEDS)],
        ];
    }
}
