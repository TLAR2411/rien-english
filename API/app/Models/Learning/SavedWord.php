<?php

namespace App\Models\Learning;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A lesson word a student saved with ⭐ ("My words", T70). */
class SavedWord extends Model
{
    protected $fillable = ['user_id', 'lesson_word_id'];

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
}
