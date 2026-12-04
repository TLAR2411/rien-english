<?php

namespace App\Models\Learning;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One word of a Typing Fight topic (T84): letters a–z, 2–12 letters, with its Khmer meaning. */
class GameTopicWord extends Model
{
    protected $fillable = ['game_topic_id', 'word', 'meaning_km', 'meaning_en', 'sort_order'];

    public function topic(): BelongsTo
    {
        return $this->belongsTo(GameTopic::class, 'game_topic_id');
    }
}
