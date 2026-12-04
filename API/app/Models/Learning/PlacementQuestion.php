<?php

namespace App\Models\Learning;

use App\Enums\QuestionType;
use App\Models\Concerns\HasSortOrder;
use App\Models\Learning\Contracts\GradableQuestion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A placement test question. It checks one level (A1, A2, B1 …). Same types as quiz questions. */
class PlacementQuestion extends Model implements GradableQuestion
{
    use HasSortOrder;

    protected $fillable = ['level_id', 'type', 'prompt', 'sort_order'];

    protected $casts = [
        'type' => QuestionType::class,
    ];

    public function level(): BelongsTo
    {
        return $this->belongsTo(Level::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(PlacementOption::class)->ordered();
    }
}
