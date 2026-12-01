<?php

namespace App\Http\Resources\Learning;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Learning\GameTopic */
class GameTopicResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name_en' => $this->name_en,
            'name_km' => $this->name_km,
            'icon' => $this->icon,
            'is_active' => $this->is_active,
            'sort_order' => $this->sort_order,
            'words_count' => $this->whenCounted('words'),
            'words' => $this->whenLoaded('words', fn () => $this->words->map->only(['word', 'meaning_km', 'meaning_en'])->values()),
            'paragraphs_count' => $this->whenCounted('paragraphs'),
            'paragraphs' => $this->whenLoaded('paragraphs', fn () => $this->paragraphs->pluck('text')->values()),
            'questions_count' => $this->whenCounted('questions'),
            // answers: the right one first
            'questions' => $this->whenLoaded('questions', fn () => $this->questions->map(fn ($q) => [
                'question' => $q->question,
                'answers' => $q->answers(),
            ])->values()),
        ];
    }
}
