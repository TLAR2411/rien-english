<?php

namespace Database\Seeders\Learning;

use App\Models\Learning\GameTopic;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Starter topics for the Typing Fight game (T84), from game-topics.php.
 * Only when there are no topics yet: topics changed in Admin → Game topics are never overwritten.
 */
class GameTopicSeeder extends Seeder
{
    public function run(): void
    {
        if (GameTopic::query()->exists()) {
            return;
        }

        DB::transaction(function () {
            foreach (require __DIR__.'/game-topics.php' as $topic) {
                $model = GameTopic::create([
                    'name_en' => $topic['name_en'],
                    'name_km' => $topic['name_km'],
                    'icon' => $topic['icon'],
                    'is_active' => true,
                ]);
                $model->replaceWords(collect($topic['words'])
                    ->map(fn (string $km, string $word) => ['word' => $word, 'meaning_km' => $km, 'meaning_en' => null])
                    ->values()
                    ->all());
            }
        });
    }
}
