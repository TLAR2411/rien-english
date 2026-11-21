<?php

namespace App\Models\Learning;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One "I knew it" / "I forgot" in the daily word review (T71). Counts for the streak. */
class WordReview extends Model
{
    protected $fillable = ['user_id', 'lesson_word_id', 'knew'];

    protected $casts = [
        'knew' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function lessonWord(): BelongsTo
    {
        return $this->belongsTo(LessonWord::class);
    }
}
