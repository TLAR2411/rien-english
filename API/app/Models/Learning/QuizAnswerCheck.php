<?php

namespace App\Models\Learning;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A quiz answer the student already checked (T89). It is locked: it is the answer
 * scored at submit, and it is deleted after the submit. Kept up to date by QuizChecks.
 */
class QuizAnswerCheck extends Model
{
    protected $fillable = ['user_id', 'quiz_id', 'question_id', 'answer', 'is_correct'];

    protected $casts = [
        'answer' => 'json',
        'is_correct' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }
}
