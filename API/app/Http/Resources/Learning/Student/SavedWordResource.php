<?php

namespace App\Http\Resources\Learning\Student;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A word in "My words" (T70): the lesson word (its id is the lesson word's id),
 * when it was saved, the day it comes back for review, and the lesson it comes from.
 * Needs lessonWord.lesson loaded.
 *
 * @mixin \App\Models\Learning\SavedWord
 */
class SavedWordResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $word = $this->lessonWord;

        return [
            'id' => $word->id,
            'word' => $word->word,
            'meaning_en' => $word->meaning_en,
            'meaning_km' => $word->meaning_km,
            'example' => $word->example,
            'audio_url' => $word->audio_url,
            'saved_at' => $this->created_at,
            // Daily review: the day the word comes back
            'due_at' => $this->due_at?->toDateString(),
            'lesson' => $word->lesson?->only(['id', 'slug', 'title_en', 'title_km']),
        ];
    }
}
