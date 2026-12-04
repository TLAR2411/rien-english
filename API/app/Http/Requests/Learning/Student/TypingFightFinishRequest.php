<?php

namespace App\Http\Requests\Learning\Student;

use App\Models\Learning\TypingFightGame;
use App\Services\Learning\TypingFightParagraphReplay;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Typing Fight: the keys a student typed in one game — keys = [[ms after the round started, "a"–"z"], …].
 * A paragraph game (T86) may also have capital letters, . , ! ? ' " : ; - and "_" (a space: Laravel trims plain spaces away).
 * - Only the student's own game (else 404), only once (else 409).
 * - Keys in time order, inside the round.
 * - Keys may not be later than the time that really passed since the game started (+ a little, for a slow internet).
 * The score is never sent: Laravel works it out from the keys (TypingFightReplay).
 * Question mode (T87) has no keys (keys = []): its answers were checked one by one.
 */
class TypingFightFinishRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $game = $this->game();
        abort_unless($game->user_id === $this->user()->id, 404);
        abort_if($game->isFinished(), 409, 'This game is already finished.');
    }

    public function rules(): array
    {
        $roundMs = $this->game()->round_seconds * 1000;
        $key = $this->game()->isParagraph()
            ? '/^[A-Za-z_'.preg_quote(TypingFightParagraphReplay::PUNCTUATION, '/').']$/'
            : '/^[a-z]$/';

        return [
            'keys' => ['present', 'array', 'max:'.($this->game()->isQuestion() ? 0 : config('learning.typing_fight.max_keys'))],
            'keys.*' => ['required', 'array', 'size:2'],
            'keys.*.0' => ['required', 'integer', 'min:0', "max:{$roundMs}"],
            'keys.*.1' => ['required', 'string', "regex:{$key}"],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $times = array_map(fn ($key) => (int) $key[0], $this->input('keys'));
            $sorted = $times;
            sort($sorted);
            if ($times !== $sorted) {
                $validator->errors()->add('keys', 'The keys must be in time order.');

                return;
            }

            $passedMs = (int) $this->game()->started_at->diffInMilliseconds(now(), true);
            if ($times && end($times) > $passedMs + (int) config('learning.typing_fight.late_slack_ms')) {
                $validator->errors()->add('keys', 'These keys are later than the time of the game.');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'keys.*.0.max' => 'A key was typed after the end of the round.',
            'keys.*.1.regex' => $this->game()->isParagraph() ? 'Only letters, space and . , ! ? \' " : ; - can be typed.' : 'Only the letters a to z can be typed.',
        ];
    }

    /** @return array<int, array{0: int, 1: string}> */
    public function keys(): array
    {
        return array_map(fn ($key) => [(int) $key[0], (string) $key[1]], $this->validated('keys'));
    }

    public function game(): TypingFightGame
    {
        return $this->route('game');
    }
}
