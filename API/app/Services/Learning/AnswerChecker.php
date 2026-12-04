<?php

namespace App\Services\Learning;

use App\Enums\QuestionType;
use App\Models\Learning\Contracts\GradableQuestion;

/**
 * Checks one answer to one question — on the server only (PLAN.md rule: never in the browser).
 * Used by lesson quizzes (QuizGrader) and the placement test (PlacementTest).
 *
 * Answers per question type:
 * - choice (multiple choice, true/false, find the error): the picked option id
 * - fill blank: the typed text
 * - word order: the words in the order the student put them
 * Typed answers are compared without caring about capitals, extra spaces or ’ vs '.
 */
class AnswerChecker
{
    /** Right shape for the question type: an option of this question, a short text, or a list of words. */
    public function fits(GradableQuestion $question, mixed $answer): bool
    {
        if ($answer === null) {
            return true;
        }

        if ($question->type->isChoice()) {
            return is_numeric($answer) && $question->options->contains('id', (int) $answer);
        }

        if ($question->type === QuestionType::WordOrder) {
            return is_array($answer) && array_is_list($answer);
        }

        return is_string($answer) && mb_strlen($answer) <= 255;
    }

    /** Keeps only an answer of the right shape for the question (anything else = no answer). */
    public function clean(GradableQuestion $question, mixed $answer): int|string|array|null
    {
        if ($question->type->isChoice()) {
            return is_numeric($answer) ? (int) $answer : null;
        }

        if ($question->type === QuestionType::WordOrder) {
            $words = is_array($answer) ? array_values(array_filter($answer, 'is_string')) : [];

            return $words ?: null;
        }

        return is_string($answer) && trim($answer) !== '' ? trim($answer) : null;
    }

    /** $answer must already be cleaned (see clean()). */
    public function isCorrect(GradableQuestion $question, mixed $answer): bool
    {
        if ($answer === null) {
            return false;
        }

        $correct = $question->options->where('is_correct', true);

        if ($question->type->isChoice()) {
            return $correct->contains('id', $answer);
        }

        $given = self::normalize($question->type === QuestionType::WordOrder ? implode(' ', $answer) : $answer);

        return $correct->contains(fn ($option) => self::normalize($option->text) === $given);
    }

    /** Lower case, one space between words, no spaces at the ends, straight apostrophes. */
    public static function normalize(string $text): string
    {
        $text = str_replace(['’', '‘', '`'], "'", $text);

        return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $text)));
    }
}
