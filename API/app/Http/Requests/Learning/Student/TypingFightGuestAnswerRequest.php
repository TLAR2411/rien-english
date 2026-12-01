<?php

namespace App\Http\Requests\Learning\Student;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Typing Fight "Question" mode for visitors (T87): one answer of a round that is not saved.
 * token = the sealed right answers the round came with, index = which question, answer = the text
 * typed (null: the time was up).
 */
class TypingFightGuestAnswerRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'token' => ['required', 'string', 'max:5000'],
            'index' => ['required', 'integer', 'min:0', 'max:'.((int) config('learning.typing_fight.questions_per_game') - 1)],
            'answer' => ['nullable', 'string', 'max:60'],
        ];
    }
}
