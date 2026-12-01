<?php

namespace App\Http\Requests\Learning\Student;

use App\Models\Learning\TypingFightGame;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Typing Fight "Question" mode (T87): a student's answer to one question of their game.
 * index = which question (0 = the first; in order, once each — the service checks), answer = the
 * text typed, or null when the time was up.
 * - Only the student's own game (else 404), only a question game (else 404), only once (else 409).
 */
class TypingFightAnswerRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $game = $this->game();
        abort_unless($game->user_id === $this->user()->id && $game->isQuestion(), 404);
        abort_if($game->isFinished(), 409, 'This game is already finished.');
    }

    public function rules(): array
    {
        return [
            'index' => ['required', 'integer', 'min:0', 'max:'.(count($this->game()->questions ?? []) - 1)],
            'answer' => ['nullable', 'string', 'max:60'],
        ];
    }

    public function game(): TypingFightGame
    {
        return $this->route('game');
    }
}
