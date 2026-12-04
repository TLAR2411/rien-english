<?php

namespace App\Http\Requests\Learning\Student;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Typing Fight with a friend: one finished word.
 * index = which word (0, 1, 2 …), keys = [[ms, "a"–"z"], …] typed for it, wrong letters too.
 * The damage is never sent: Laravel works it out (TypingFightRooms::word).
 */
class FightRoomWordRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'index' => ['required', 'integer', 'min:0', 'max:10000'],
            'keys' => ['required', 'array', 'min:1', 'max:60'],
            'keys.*' => ['required', 'array', 'size:2'],
            'keys.*.0' => ['required', 'integer', 'min:0'],
            'keys.*.1' => ['required', 'string', 'regex:/^[a-z]$/'],
        ];
    }

    /** @return array<int, array{0: int, 1: string}> */
    public function keys(): array
    {
        return array_map(fn ($key) => [(int) $key[0], (string) $key[1]], $this->validated('keys'));
    }
}
