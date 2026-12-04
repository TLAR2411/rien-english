<?php

namespace App\Http\Resources\Learning;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Learning\SpeakingSentence */
class SpeakingSentenceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'level_id' => $this->level_id,
            'level' => $this->whenLoaded('level', fn () => $this->level?->only(['id', 'code', 'name'])),
            'text' => $this->text,
            'meaning_km' => $this->meaning_km,
            'is_active' => $this->is_active,
            'sort_order' => $this->sort_order,
            // How many times students practised it, and their average score
            'attempts_count' => $this->whenCounted('attempts'),
            'average_score' => $this->whenAggregated('attempts', 'score', 'avg', fn ($avg) => $avg === null ? null : (int) round($avg)),
        ];
    }
}
