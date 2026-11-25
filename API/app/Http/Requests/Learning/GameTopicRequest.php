<?php

namespace App\Http\Requests\Learning;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Admin → Game topics (T84): a topic with its words.
 * words = [{ word, meaning_km, meaning_en? }] — each word: letters a–z only, 2–12 letters
 * (the game keyboard), once per topic, with its Khmer meaning.
 */
class GameTopicRequest extends FormRequest
{
    public const MIN_WORDS = 5;

    public const MAX_WORDS = 200;

    protected function prepareForValidation(): void
    {
        $words = collect($this->input('words', []))
            ->filter(fn ($w) => is_array($w))
            ->map(fn (array $w) => [
                'word' => mb_strtolower(trim((string) ($w['word'] ?? ''))),
                'meaning_km' => trim((string) ($w['meaning_km'] ?? '')),
                'meaning_en' => trim((string) ($w['meaning_en'] ?? '')) ?: null,
            ])
            ->values()
            ->all();

        $this->merge([
            'name_en' => trim((string) $this->name_en),
            'words' => $words,
            'is_active' => $this->boolean('is_active', true),
        ]);
    }

    public function rules(): array
    {
        return [
            'name_en' => ['required', 'string', 'max:60', Rule::unique('game_topics')->ignore($this->route('game_topic'))],
            'name_km' => ['nullable', 'string', 'max:60'],
            'icon' => ['nullable', 'string', 'max:40', 'regex:/^tabler-[a-z0-9-]+$/'],
            'is_active' => ['boolean'],
            'words' => ['required', 'array', 'min:'.self::MIN_WORDS, 'max:'.self::MAX_WORDS],
            'words.*.word' => ['required', 'string', 'regex:/^[a-z]{2,12}$/', 'distinct'],
            'words.*.meaning_km' => ['required', 'string', 'max:100'],
            'words.*.meaning_en' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'words.min' => 'A topic needs at least '.self::MIN_WORDS.' words.',
            'words.*.word.regex' => 'Word ":input": use letters a–z only, 2 to 12 letters (no spaces).',
            'words.*.word.distinct' => 'Word ":input" is in the list twice.',
            'words.*.meaning_km.required' => 'Every word needs its Khmer meaning.',
        ];
    }

    /** The topic's own fields (the words are saved apart). */
    public function topic(): array
    {
        return collect($this->validated())->except('words')->all() + ['icon' => $this->validated('icon') ?: 'tabler-category'];
    }

    public function words(): array
    {
        return $this->validated('words');
    }
}
