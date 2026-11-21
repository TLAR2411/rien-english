<?php

namespace App\Models\Learning;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A quiz question a student got wrong ("Practice my mistakes", T69).
 * fixed_at = they answered it right later; null = it is still in their list.
 * Kept up to date by MistakeBook.
 */
class StudentMistake extends Model
{
    protected $fillable = ['user_id', 'question_id', 'wrong_count', 'last_wrong_at', 'fixed_at'];

    protected $casts = [
        'wrong_count' => 'integer',
        'last_wrong_at' => 'datetime',
        'fixed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    /** Still in the list: not answered right yet. */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNull('fixed_at');
    }

    /** Only questions of lessons students can see (a lesson moved back to draft hides its questions). */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->whereHas('question.quiz.lesson', fn (Builder $lesson) => $lesson->visible());
    }
}
