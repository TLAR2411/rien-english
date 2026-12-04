<?php

namespace App\Http\Requests\Learning\Student;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Browser mode of speaking practice (T104): what the browser's speech recognition heard.
 * transcripts: its guesses, best first (1–5, each up to 500 letters). Laravel compares them with the
 * sentence and keeps the best match.
 */
class SpeakHeardRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'transcripts' => ['required', 'array', 'min:1', 'max:5'],
            'transcripts.*' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'transcripts.required' => 'Please say the sentence first.',
        ];
    }

    /** @return array<int, string> */
    public function transcripts(): array
    {
        return array_map(fn ($t) => (string) $t, $this->validated('transcripts'));
    }
}
