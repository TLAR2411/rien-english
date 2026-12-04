<?php

namespace App\Http\Resources\Learning\Student;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A level certificate. With the student loaded, it has the names to print on it.
 *
 * @mixin \App\Models\Learning\Certificate
 */
class CertificateResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'code' => $this->code,
            'issued_at' => $this->issued_at?->toIso8601String(),
            'level' => $this->whenLoaded('level', fn () => $this->level->only(['id', 'code', 'name', 'name_km'])),
            'student' => $this->whenLoaded('user', fn () => $this->user->only(['name_en', 'name_kh'])),
        ];
    }
}
