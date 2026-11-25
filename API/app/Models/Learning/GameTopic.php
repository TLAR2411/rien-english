<?php

namespace App\Models\Learning;

use App\Models\Concerns\HasSortOrder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/** A Typing Fight topic (T84), e.g. "Animals — សត្វ", with its words. Admin → Game topics. */
class GameTopic extends Model
{
    use HasSortOrder;

    protected $fillable = ['name_en', 'name_km', 'icon', 'sort_order', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function words(): HasMany
    {
        return $this->hasMany(GameTopicWord::class)->orderBy('sort_order');
    }

    /**
     * The topic gets exactly these words (in this order).
     *
     * @param  array<int, array{word: string, meaning_km: string, meaning_en: ?string}>  $words
     */
    public function replaceWords(array $words): void
    {
        DB::transaction(function () use ($words) {
            $this->words()->delete();
            $now = now();
            GameTopicWord::insert(array_map(fn (array $w, int $i) => [
                'game_topic_id' => $this->id,
                'word' => $w['word'],
                'meaning_km' => $w['meaning_km'],
                'meaning_en' => $w['meaning_en'] ?? null,
                'sort_order' => $i + 1,
                'created_at' => $now,
                'updated_at' => $now,
            ], $words, array_keys($words)));
        });
    }
}
