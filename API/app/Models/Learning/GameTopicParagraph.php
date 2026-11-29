<?php

namespace App\Models\Learning;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One short text of a Typing Fight topic (T86), for "Paragraph" mode. English letters, spaces and
 * simple punctuation; students type the letters and spaces (TypingFightParagraphReplay::typedText).
 */
class GameTopicParagraph extends Model
{
    protected $fillable = ['game_topic_id', 'text', 'sort_order'];

    public function topic(): BelongsTo
    {
        return $this->belongsTo(GameTopic::class, 'game_topic_id');
    }
}
