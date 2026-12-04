<?php

namespace App\Http\Resources\Learning\Student;

use App\Models\Learning\Question;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One question AFTER the student answered it: their answer, right or wrong,
 * the correct answer and the explanation. Needs the question's options loaded.
 * Used by quiz results (QuizResultResource) and "Practice my mistakes".
 *
 * @mixin Question
 */
class QuestionResultResource extends JsonResource
{
    public function __construct(Question $question, private mixed $answer, private bool $isCorrect)
    {
        parent::__construct($question);
    }

    public function toArray(Request $request): array
    {
        $correct = $this->options->where('is_correct', true);
        $isChoice = $this->type->isChoice();

        return [
            ...(new StudentQuestionResource($this->resource))->resolve($request),
            'your_answer' => $this->answer,
            'is_correct' => $this->isCorrect,
            // Choice types: the correct option id. Typed types: the accepted answers.
            'correct_option_id' => $isChoice ? $correct->first()?->id : null,
            'correct_answers' => $isChoice ? [] : $correct->pluck('text')->values(),
            'correct_text' => $correct->first()?->text,
            'explanation' => $this->explanation,
            'explanation_km' => $this->explanation_km,
        ];
    }
}
