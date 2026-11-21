<?php

namespace App\Models\Learning;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A lesson word a student saved with ⭐ ("My words", T70).
 * Daily review (T71): `due_at` = the day it comes back, `step` = times known in a row
 * (WordReview decides the next day). A new word comes back tomorrow.
 */
class SavedWord extends Model
{
    protected $fillable = ['user_id', 'lesson_word_id', 'step', 'due_at', 'last_reviewed_at'];

    protected $casts = [
        'step' => 'integer',
        'due_at' => 'date',
        'last_reviewed_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (SavedWord $word) {
            $word->due_at ??= today()->addDay();
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function lessonWord(): BelongsTo
    {
        return $this->belongsTo(LessonWord::class);
    }

    /** Only words of lessons students can see (a lesson moved back to draft hides its words). */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->whereHas('lessonWord.lesson', fn (Builder $lesson) => $lesson->visible());
    }

    /** Words to review today (or missed on an earlier day). */
    public function scopeDue(Builder $query): Builder
    {
        return $query->whereDate('due_at', '<=', today());
    }
}
