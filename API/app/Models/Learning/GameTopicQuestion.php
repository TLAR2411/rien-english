<?php

namespace App\Models\Learning;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One question of a Typing Fight topic (T87), for "Question" mode: the question, its right answer
 * and two wrong answers. The game shows the 3 answers in a new order; the student types one.
 * The right answer stays on the server until the student has answered.
 */
class GameTopicQuestion extends Model
{
    protected $fillable = ['game_topic_id', 'question', 'answer', 'wrong_1', 'wrong_2', 'sort_order'];

    public function topic(): BelongsTo
    {
        return $this->belongsTo(GameTopic::class, 'game_topic_id');
    }

    /**
     * The 3 answers, the right one first.
     *
     * @return array{0: string, 1: string, 2: string}
     */
    public function answers(): array
    {
        return [$this->answer, $this->wrong_1, $this->wrong_2];
    }
}
