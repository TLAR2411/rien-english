<?php

namespace App\Http\Requests\Learning\Student;

use App\Models\Learning\GameTopic;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Typing Fight: the topic to play (T85) — a topic that is on, or empty = Mixed (all topics). */
class TypingFightTopicRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'topic' => ['nullable', 'integer', Rule::exists('game_topics', 'id')->where('is_active', true)],
        ];
    }

    /** The chosen topic, or null for Mixed. */
    public function topic(): ?GameTopic
    {
        $id = $this->validated('topic');

        return $id ? GameTopic::find($id) : null;
    }
}
