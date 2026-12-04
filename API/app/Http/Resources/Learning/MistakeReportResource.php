<?php

namespace App\Http\Resources\Learning;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A mistake report for the admin Reports inbox.
 *
 * @mixin \App\Models\Learning\MistakeReport
 */
class MistakeReportResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reason' => $this->reason,
            'message' => $this->message,
            'status' => $this->status,
            'created_at' => $this->created_at,
            'handled_at' => $this->handled_at,
            // null = a visitor (not logged in)
            'reporter' => $this->whenLoaded('user', fn () => $this->user?->only(['id', 'name_en', 'name_kh', 'email'])),
            'handler' => $this->whenLoaded('handler', fn () => $this->handler?->only(['id', 'name_en', 'name_kh'])),
            'lesson' => $this->whenLoaded('lesson', fn () => [
                ...$this->lesson->only(['id', 'slug', 'title_en']),
                'level' => $this->lesson->course?->level?->code,
            ]),
            // null = the report is about the lesson itself
            'question' => $this->whenLoaded('question', fn () => $this->question?->only(['id', 'type', 'prompt'])),
        ];
    }
}
