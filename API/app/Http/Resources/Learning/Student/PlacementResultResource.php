<?php

namespace App\Http\Resources\Learning\Student;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A placement test result: the suggested level and the score per tested level.
 *
 * @mixin \App\Models\Learning\PlacementResult
 */
class PlacementResultResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'level' => $this->level?->only(['id', 'code', 'name', 'name_km']),
            'score' => $this->score,
            'total' => $this->total,
            'levels' => $this->levels,
            'taken_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
