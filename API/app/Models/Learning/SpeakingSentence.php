<?php

namespace App\Models\Learning;

use App\Models\Concerns\HasSortOrder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A sentence for speaking practice (T97), e.g. "I have a cat." — ខ្ញុំមានឆ្មាមួយ។ Admin → Speaking. */
class SpeakingSentence extends Model
{
    use HasSortOrder;

    protected $fillable = ['level_id', 'text', 'meaning_km', 'sort_order', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /** Sentences are numbered inside their level. */
    public function sortGroupColumn(): ?string
    {
        return 'level_id';
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function level(): BelongsTo
    {
        return $this->belongsTo(Level::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(SpeakingAttempt::class);
    }
}
