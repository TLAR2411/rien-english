<?php

namespace App\Models\Learning\Contracts;

use App\Enums\QuestionType;
use Illuminate\Support\Collection;

/**
 * A question that AnswerChecker can grade: lesson quiz questions and placement test questions.
 * Each option has `id`, `text` and `is_correct` (see App\Enums\QuestionType for what they mean).
 *
 * @property int $id
 * @property QuestionType $type
 * @property Collection $options
 */
interface GradableQuestion {}
