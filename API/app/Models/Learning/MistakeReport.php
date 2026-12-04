<?php

namespace App\Models\Learning;

use App\Enums\ReportReason;
use App\Enums\ReportStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A mistake someone found in a lesson or in one of its quiz questions (T40). */
class MistakeReport extends Model
{
    protected $fillable = ['user_id', 'lesson_id', 'question_id', 'reason', 'message', 'status', 'handled_by', 'handled_at'];

    protected $casts = [
        'reason' => ReportReason::class,
        'status' => ReportStatus::class,
        'handled_at' => 'datetime',
    ];

    protected $attributes = [
        'status' => 'open',
    ];

    /** Who sent it (empty = a visitor). */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    /** The admin / teacher who marked it fixed or ignored. */
    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}
