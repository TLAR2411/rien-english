<?php

namespace App\Models\Learning;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One finished "Practice my mistakes" round (T69). Counts for the streak. */
class MistakePractice extends Model
{
    protected $fillable = ['user_id', 'score', 'total'];

    protected $casts = [
        'score' => 'integer',
        'total' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
