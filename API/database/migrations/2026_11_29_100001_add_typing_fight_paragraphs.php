<?php

use Database\Seeders\Learning\GameTopicParagraphSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Typing Fight "Paragraph" mode (T86).
 * - game_topic_paragraphs: short texts of a topic (Admin → Game topics)
 * - typing_fight_games: kind words | paragraph, and the paragraph played
 * - Admin → Settings: paragraph time (enough time to type this many words a minute)
 * - starter paragraphs for the starter topics (GameTopicParagraphSeeder)
 */
return new class extends Migration
{
    private const SETTING = 'typing_fight_paragraph_wpm';

    public function up(): void
    {
        Schema::create('game_topic_paragraphs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_topic_id')->constrained()->cascadeOnDelete();
            $table->string('text', 600);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::table('typing_fight_games', function (Blueprint $table) {
            $table->string('kind', 10)->default('words')->after('mode');
            $table->text('paragraph')->nullable()->after('words');
        });

        $now = now();
        DB::table('settings')->insertOrIgnore([
            'key' => self::SETTING,
            'name' => 'Typing Fight paragraph time (words a minute)',
            'type' => 'int',
            'value' => '15',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        (new GameTopicParagraphSeeder)->run();
    }

    public function down(): void
    {
        DB::table('settings')->where('key', self::SETTING)->delete();
        Schema::table('typing_fight_games', function (Blueprint $table) {
            $table->dropColumn(['kind', 'paragraph']);
        });
        Schema::dropIfExists('game_topic_paragraphs');
    }
};
