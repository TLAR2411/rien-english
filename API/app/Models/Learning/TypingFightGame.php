<?php

namespace App\Models\Learning;

use App\Models\User;
use App\Services\Learning\TypingFightParagraphReplay;
use App\Services\Learning\TypingFightQuestions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One Typing Fight game (T80). Made at the start; the result is filled in by Laravel at the end.
 * kind: "words" (one word at a time), "paragraph" (T86: type a short text, `paragraph`) or
 * "question" (T87: `questions` with 3 answers each, the student's `answers`; round_seconds = time for one question).
 */
class TypingFightGame extends Model
{
    protected $fillable = [
        'user_id', 'mode', 'kind', 'opponent_id', 'level_id', 'game_topic_id', 'speed', 'round_seconds',
        'words', 'paragraph', 'questions', 'answers', 'cpu_words', 'cpu_events', 'started_at', 'finished_at',
        'result', 'knock_out', 'seconds', 'words_typed', 'letters_right', 'mistakes',
        'accuracy', 'wpm', 'hp_left', 'opponent_hp_left',
    ];

    protected $casts = [
        'words' => 'array',
        'questions' => 'array',
        'answers' => 'array',
        'cpu_words' => 'array',
        'cpu_events' => 'array',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
        'knock_out' => 'boolean',
        'round_seconds' => 'integer',
        'seconds' => 'integer',
        'words_typed' => 'integer',
        'letters_right' => 'integer',
        'mistakes' => 'integer',
        'accuracy' => 'integer',
        'wpm' => 'integer',
        'hp_left' => 'integer',
        'opponent_hp_left' => 'integer',
    ];

    public function scopeFinished(Builder $query): Builder
    {
        return $query->whereNotNull('finished_at');
    }

    public function isParagraph(): bool
    {
        return $this->kind === TypingFightParagraphReplay::KIND;
    }

    public function isQuestion(): bool
    {
        return $this->kind === TypingFightQuestions::KIND;
    }

    public function isFinished(): bool
    {
        return $this->finished_at !== null;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function level(): BelongsTo
    {
        return $this->belongsTo(Level::class);
    }

    /** The topic played (T85); null = Mixed. */
    public function topic(): BelongsTo
    {
        return $this->belongsTo(GameTopic::class, 'game_topic_id');
    }
}
