<?php

namespace Database\Seeders\Learning;

use App\Models\Learning\GameTopic;
use Illuminate\Database\Seeder;

/**
 * Starter paragraphs for Typing Fight "Paragraph" mode (T86), from game-topic-paragraphs.php.
 * Only for starter topics that are still there and have no paragraphs yet: paragraphs written in
 * Admin → Game topics are never overwritten.
 */
class GameTopicParagraphSeeder extends Seeder
{
    public function run(): void
    {
        $starter = require __DIR__.'/game-topic-paragraphs.php';

        GameTopic::query()
            ->whereIn('name_en', array_keys($starter))
            ->whereDoesntHave('paragraphs')
            ->get()
            ->each(fn (GameTopic $topic) => $topic->replaceParagraphs($starter[$topic->name_en]));
    }
}
