<?php

namespace App\Models\Learning;

use App\Models\Concerns\HasSortOrder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/** A Typing Fight topic (T84), e.g. "Animals — សត្វ", with its words, paragraphs (T86) and questions (T87). Admin → Game topics. */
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

    /** Short texts for "Paragraph" mode (T86). */
    public function paragraphs(): HasMany
    {
        return $this->hasMany(GameTopicParagraph::class)->orderBy('sort_order');
    }

    /** Questions with 3 answers for "Question" mode (T87). */
    public function questions(): HasMany
    {
        return $this->hasMany(GameTopicQuestion::class)->orderBy('sort_order');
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

    /**
     * The topic gets exactly these paragraphs (in this order).
     *
     * @param  array<int, string>  $texts
     */
    public function replaceParagraphs(array $texts): void
    {
        DB::transaction(function () use ($texts) {
            $this->paragraphs()->delete();
            $now = now();
            GameTopicParagraph::insert(array_map(fn (string $text, int $i) => [
                'game_topic_id' => $this->id,
                'text' => $text,
                'sort_order' => $i + 1,
                'created_at' => $now,
                'updated_at' => $now,
            ], array_values($texts), array_keys(array_values($texts))));
        });
    }

    /**
     * The topic gets exactly these questions (in this order). answers = [right, wrong, wrong].
     *
     * @param  array<int, array{question: string, answers: array{0: string, 1: string, 2: string}}>  $questions
     */
    public function replaceQuestions(array $questions): void
    {
        DB::transaction(function () use ($questions) {
            $this->questions()->delete();
            $now = now();
            GameTopicQuestion::insert(array_map(fn (array $q, int $i) => [
                'game_topic_id' => $this->id,
                'question' => $q['question'],
                'answer' => $q['answers'][0],
                'wrong_1' => $q['answers'][1],
                'wrong_2' => $q['answers'][2],
                'sort_order' => $i + 1,
                'created_at' => $now,
                'updated_at' => $now,
            ], array_values($questions), array_keys(array_values($questions))));
        });
    }
}
