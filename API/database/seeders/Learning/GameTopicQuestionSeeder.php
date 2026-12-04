<?php

namespace Database\Seeders\Learning;

use App\Models\Learning\GameTopic;
use Illuminate\Database\Seeder;

/**
 * Starter questions for Typing Fight "Question" mode (T87), from game-topic-questions.php.
 * Only for starter topics that are still there and have no questions yet: questions written in
 * Admin → Game topics are never overwritten.
 */
class GameTopicQuestionSeeder extends Seeder
{
    public function run(): void
    {
        $starter = require __DIR__.'/game-topic-questions.php';

        GameTopic::query()
            ->whereIn('name_en', array_keys($starter))
            ->whereDoesntHave('questions')
            ->get()
            ->each(fn (GameTopic $topic) => $topic->replaceQuestions(array_map(
                fn (array $q) => ['question' => $q[0], 'answers' => array_slice($q, 1, 3)],
                $starter[$topic->name_en],
            )));
    }
}
