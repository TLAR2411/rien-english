<?php

namespace App\Models\Learning;

use App\Models\Concerns\HasSortOrder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An answer option of a placement question (typed questions: one accepted answer).
 * `is_correct` is hidden from JSON: correct answers never reach the browser.
 */
class PlacementOption extends Model
{
    use HasSortOrder;

    protected $fillable = ['placement_question_id', 'text', 'is_correct', 'sort_order'];

    protected $hidden = ['is_correct'];

    protected $casts = [
        'is_correct' => 'boolean',
    ];

    public function sortGroupColumn(): ?string
    {
        return 'placement_question_id';
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(PlacementQuestion::class, 'placement_question_id');
    }
}
