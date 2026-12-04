<?php

namespace App\Models\Learning;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One scored recording of a speaking sentence (T97). The recording is not kept, only the scores:
 * score (overall), accuracy, fluency, completeness (0–100) and each word's score
 * (see App\Services\Learning\Speaking\PronunciationResult). is_sample = made by the fake driver.
 * source (T104): azure | fake | browser (the browser's speech recognition; no fluency score).
 */
class SpeakingAttempt extends Model
{
    protected $fillable = ['user_id', 'speaking_sentence_id', 'score', 'accuracy', 'fluency', 'completeness', 'words', 'is_sample', 'source'];

    protected $casts = [
        'score' => 'integer',
        'accuracy' => 'integer',
        'fluency' => 'integer', // null for browser scores
        'completeness' => 'integer',
        'words' => 'array',
        'is_sample' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sentence(): BelongsTo
    {
        return $this->belongsTo(SpeakingSentence::class, 'speaking_sentence_id');
    }
}
