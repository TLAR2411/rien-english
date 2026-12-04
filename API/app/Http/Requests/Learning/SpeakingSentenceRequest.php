<?php

namespace App\Http\Requests\Learning;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Admin → Speaking (T97): one practice sentence.
 * text: English letters, spaces and . , ! ? ' " : ; - only (write numbers as words: the scoring
 * service hears "ten", not "10"), up to config learning.speaking.sentence_max_length letters, at most 25 words.
 */
class SpeakingSentenceRequest extends FormRequest
{
    public const TEXT_PATTERN = '/^[A-Za-z][A-Za-z ,.!?\'":;\-]*$/';

    public const MAX_WORDS = 25;

    protected function prepareForValidation(): void
    {
        $this->merge([
            // One space between words; curly quotes become plain
            'text' => is_string($this->text) ? trim(preg_replace('/\s+/u', ' ', strtr($this->text, ['’' => "'", '‘' => "'", '“' => '"', '”' => '"']))) : $this->text,
            'meaning_km' => is_string($this->meaning_km) ? trim($this->meaning_km) : $this->meaning_km,
            'is_active' => $this->boolean('is_active', true),
        ]);
    }

    public function rules(): array
    {
        return [
            'level_id' => ['required', 'integer', Rule::exists('levels', 'id')],
            'text' => [
                'required', 'string', 'min:2', 'max:'.(int) config('learning.speaking.sentence_max_length'), 'regex:'.self::TEXT_PATTERN,
                function (string $attribute, mixed $value, \Closure $fail) {
                    if (str_word_count((string) $value) > self::MAX_WORDS) {
                        $fail('A sentence can have at most '.self::MAX_WORDS.' words. Short sentences are easier to practise.');
                    }
                },
                Rule::unique('speaking_sentences')->where('level_id', $this->input('level_id'))->ignore($this->route('speaking_sentence')),
            ],
            'meaning_km' => ['nullable', 'string', 'max:300'],
            'is_active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'text.regex' => 'Use English letters and . , ! ? \' " : ; - only. Write numbers as words ("ten", not "10").',
            'text.unique' => 'This sentence is already in this level.',
        ];
    }
}
