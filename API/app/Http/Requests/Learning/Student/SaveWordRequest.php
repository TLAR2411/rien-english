<?php

namespace App\Http\Requests\Learning\Student;

use App\Models\Learning\LessonWord;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A student saves a lesson word with ⭐ ("My words", T70).
 * The word must belong to a lesson students can see, and a student can keep
 * at most config learning.words.max_saved words.
 */
class SaveWordRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'lesson_word_id' => ['required', 'integer', $this->visibleWord(...), $this->roomLeft(...)],
        ];
    }

    public function word(): LessonWord
    {
        return LessonWord::findOrFail($this->validated('lesson_word_id'));
    }

    private function visibleWord(string $attribute, mixed $value, Closure $fail): void
    {
        $visible = LessonWord::whereKey($value)->whereHas('lesson', fn ($lesson) => $lesson->visible())->exists();

        if (! $visible) {
            $fail('This word was not found.');
        }
    }

    private function roomLeft(string $attribute, mixed $value, Closure $fail): void
    {
        $saved = $this->user()->savedWords();
        $max = config('learning.words.max_saved');

        if (! (clone $saved)->where('lesson_word_id', $value)->exists() && $saved->count() >= $max) {
            $fail("You can save up to {$max} words. Remove some first.");
        }
    }
}
