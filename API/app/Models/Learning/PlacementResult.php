<?php

namespace App\Models\Learning;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One time a student took the placement test: score per level and the suggested level. */
class PlacementResult extends Model
{
    protected $fillable = ['user_id', 'level_id', 'score', 'total', 'levels'];

    protected $casts = [
        'score' => 'integer',
        'total' => 'integer',
        'levels' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function level(): BelongsTo
    {
        return $this->belongsTo(Level::class);
    }
}
