<?php

namespace App\Http\Requests\Learning\Student;

use App\Services\Learning\TypingFight;
use Illuminate\Validation\Rule;

/**
 * Typing Fight: start a game against the computer — the topic (empty = Mixed), the computer speed
 * (paragraph and question mode: how hard it hits) and the kind: "words" (default), "paragraph" (T86)
 * or "question" (T87).
 */
class TypingFightStartRequest extends TypingFightTopicRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'speed' => ['required', 'string', Rule::in(TypingFight::SPEEDS)],
            'kind' => ['nullable', 'string', Rule::in(TypingFight::KINDS)],
        ];
    }

    public function kind(): string
    {
        return $this->validated('kind') ?? 'words';
    }
}
