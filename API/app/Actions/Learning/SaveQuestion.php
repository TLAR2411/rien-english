<?php

namespace App\Actions\Learning;

use App\Http\Requests\Learning\QuestionRequest;
use App\Models\Learning\Question;
use App\Models\Learning\QuestionOption;
use App\Models\Learning\Quiz;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Creates or updates a question and its options, in one transaction.
 *
 * Options are updated in place, so an option keeps its id: students' answers
 * (old results, answers checked with T89 and not submitted yet) save the picked
 * option's id, and a new id would grade a right answer as wrong. Only the options
 * the teacher removed are deleted.
 */
class SaveQuestion
{
    public function handle(QuestionRequest $request, Quiz $quiz, ?Question $question = null): Question
    {
        return DB::transaction(function () use ($request, $quiz, $question) {
            $question ??= new Question(['quiz_id' => $quiz->id]);
            $question->fill($request->questionData())->save();

            $unused = $question->options()->get()->keyBy('id');
            $keep = [];
            foreach ($request->optionsData() as $position => $data) {
                $option = $this->takeMatch($unused, $data) ?? new QuestionOption(['question_id' => $question->id]);
                $option->fill([
                    'text' => $data['text'],
                    'is_correct' => $data['is_correct'],
                    'sort_order' => $position + 1,
                ])->save();
                $keep[] = $option->id;
            }
            $question->options()->whereKeyNot($keep)->delete();

            return $question->load('options');
        });
    }

    /** The saved option this one is: the same id, else the same text (ignoring capitals). */
    private function takeMatch(Collection $unused, array $data): ?QuestionOption
    {
        $match = $unused->get($data['id'])
            ?? $unused->first(fn (QuestionOption $option) => mb_strtolower($option->text) === mb_strtolower($data['text']));

        if ($match) {
            $unused->forget($match->id);
        }

        return $match;
    }
}
