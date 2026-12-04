<?php

namespace App\Http\Requests\Learning;

use App\Services\Learning\TypingFightParagraphReplay;
use App\Services\Learning\TypingFightQuestions;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Admin → Game topics (T84): a topic with its words.
 * words = [{ word, meaning_km, meaning_en? }] — each word: letters a–z only, 2–12 letters
 * (the game keyboard), once per topic, with its Khmer meaning.
 * paragraphs = ["My family has a dog. …"] (T86, optional, for Paragraph mode) — English letters,
 * spaces and simple punctuation (no numbers), 40–400 letters to type, at most 20.
 * questions = [{ question, answers: [right, wrong, wrong] }] (T87, optional, for Question mode) — up to 150
 * letters; each answer English letters, space, ' and -, 1–30 letters; the 3 answers all different and
 * none the start of another ("go" / "goes": the longer one could never be typed), at most 50.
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

        // One space between words; empty paragraphs are dropped
        $paragraphs = collect($this->input('paragraphs', []))
            ->filter(fn ($p) => is_string($p))
            ->map(fn (string $p) => trim(preg_replace('/\s+/u', ' ', $p)))
            ->filter()
            ->values()
            ->all();

        // One space between words; curly ’ becomes '
        $clean = fn ($text) => is_string($text) ? trim(preg_replace('/\s+/u', ' ', strtr($text, ['’' => "'", '‘' => "'"]))) : $text;
        $questions = collect($this->input('questions', []))
            ->filter(fn ($q) => is_array($q))
            ->map(fn (array $q) => [
                'question' => $clean($q['question'] ?? ''),
                'answers' => is_array($q['answers'] ?? null) ? array_map($clean, array_values($q['answers'])) : $q['answers'] ?? null,
            ])
            ->values()
            ->all();

        $this->merge([
            'name_en' => trim((string) $this->name_en),
            'words' => $words,
            'paragraphs' => $paragraphs,
            'questions' => $questions,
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
            'paragraphs' => ['array', 'max:'.config('learning.typing_fight.max_paragraphs')],
            'paragraphs.*' => ['string', 'max:600', 'regex:'.config('learning.typing_fight.paragraph_pattern'), 'distinct', $this->paragraphLength(...)],
            'questions' => ['array', 'max:'.config('learning.typing_fight.max_questions')],
            'questions.*.question' => ['required', 'string', 'min:3', 'max:'.config('learning.typing_fight.question_max_length'), 'distinct'],
            'questions.*.answers' => ['required', 'array', 'size:3'],
            'questions.*.answers.*' => ['required', 'string', 'regex:'.config('learning.typing_fight.answer_pattern')],
        ];
    }

    /** The 3 answers of a question: all different, and none is the start of another. */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            foreach ($this->input('questions', []) as $i => $question) {
                $answers = array_map([TypingFightQuestions::class, 'normalize'], $question['answers']);
                foreach ($answers as $a => $one) {
                    foreach ($answers as $b => $other) {
                        if ($a !== $b && str_starts_with($other, $one)) {
                            $validator->errors()->add("questions.{$i}.answers", 'Question '.($i + 1).($one === $other
                                ? ': two answers are the same.'
                                : ": \"{$one}\" is the start of \"{$other}\". Students could not type the longer one. Change one answer."));

                            continue 3;
                        }
                    }
                }
            }
        }];
    }

    /** Not too short or long to type (letters and spaces, without punctuation). */
    private function paragraphLength(string $attribute, mixed $value, Closure $fail): void
    {
        $min = (int) config('learning.typing_fight.paragraph_letters_min');
        $max = (int) config('learning.typing_fight.paragraph_letters_max');
        $length = strlen(TypingFightParagraphReplay::typedText((string) $value));
        $number = (int) substr($attribute, strlen('paragraphs.')) + 1;

        if ($length < $min || $length > $max) {
            $fail("Paragraph {$number} is too ".($length < $min ? 'short' : 'long')." ({$length} letters). Write {$min} to {$max} letters.");
        }
    }

    public function messages(): array
    {
        return [
            'words.min' => 'A topic needs at least '.self::MIN_WORDS.' words.',
            'words.*.word.regex' => 'Word ":input": use letters a–z only, 2 to 12 letters (no spaces).',
            'words.*.word.distinct' => 'Word ":input" is in the list twice.',
            'words.*.meaning_km.required' => 'Every word needs its Khmer meaning.',
            'paragraphs.max' => 'A topic can have at most :max paragraphs.',
            'paragraphs.*.regex' => 'Paragraphs: use English letters and . , ! ? \' " : ; - only. Write numbers as words ("ten", not "10").',
            'paragraphs.*.distinct' => 'A paragraph is in the list twice.',
            'questions.max' => 'A topic can have at most :max questions.',
            'questions.*.question.required' => 'Every question needs its text.',
            'questions.*.question.max' => 'A question can have at most :max letters.',
            'questions.*.question.distinct' => 'A question is in the list twice.',
            'questions.*.answers.size' => 'Every question needs 3 answers: the right one, then two wrong ones.',
            'questions.*.answers.*.required' => 'Every question needs 3 answers: the right one, then two wrong ones.',
            'questions.*.answers.*.regex' => 'Answer ":input": use English letters, space, \' and - only, up to 30 letters.',
        ];
    }

    /** The topic's own fields (the words, paragraphs and questions are saved apart). */
    public function topic(): array
    {
        return collect($this->validated())->except(['words', 'paragraphs', 'questions'])->all() + ['icon' => $this->validated('icon') ?: 'tabler-category'];
    }

    public function words(): array
    {
        return $this->validated('words');
    }

    /** @return array<int, string> */
    public function paragraphs(): array
    {
        return $this->validated('paragraphs') ?? [];
    }

    /** @return array<int, array{question: string, answers: array{0: string, 1: string, 2: string}}> */
    public function questions(): array
    {
        return $this->validated('questions') ?? [];
    }
}
