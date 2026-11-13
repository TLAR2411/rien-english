<?php

namespace Database\Seeders\Learning;

use App\Models\Learning\Level;
use App\Models\Learning\PlacementQuestion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Placement test questions from ./placement-test.php (T38).
 * Safe to run again: the questions are replaced. Old results only keep scores
 * per level, so they do not depend on the questions.
 */
class PlacementTestSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            PlacementQuestion::query()->delete();

            foreach (require __DIR__.'/placement-test.php' as $code => $questions) {
                $level = Level::where('code', $code)->first()
                    ?? throw new RuntimeException("Level [{$code}] not found. Run LevelSeeder first.");

                foreach ($questions as $position => $item) {
                    $question = PlacementQuestion::create([
                        'level_id' => $level->id,
                        'type' => $item['type'],
                        'prompt' => $item['prompt'],
                        'sort_order' => $position + 1,
                    ]);

                    foreach (SampleLessonSeeder::optionsFor($item) as $order => [$text, $isCorrect]) {
                        $question->options()->create(['text' => $text, 'is_correct' => $isCorrect, 'sort_order' => $order + 1]);
                    }
                }
            }
        });
    }
}
