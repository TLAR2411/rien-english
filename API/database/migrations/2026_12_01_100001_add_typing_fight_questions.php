<?php

use Database\Seeders\Learning\GameTopicQuestionSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Typing Fight "Question" mode (T87).
 * - game_topic_questions: questions of a topic, with the right answer and two wrong ones (Admin → Game topics)
 * - typing_fight_games: the questions of the game (answers in the order shown + which one is right)
 *   and the student's answers
 * - Admin → Settings: seconds to answer one question
 * - starter questions for the starter topics (GameTopicQuestionSeeder)
 */
return new class extends Migration
{
    private const SETTING = 'typing_fight_question_seconds';

    public function up(): void
    {
        Schema::create('game_topic_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_topic_id')->constrained()->cascadeOnDelete();
            $table->string('question', 200);
            $table->string('answer', 40);   // the right answer
            $table->string('wrong_1', 40);
            $table->string('wrong_2', 40);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::table('typing_fight_games', function (Blueprint $table) {
            // [{ question, answers: [3, in the order shown], right: index }]
            $table->json('questions')->nullable()->after('paragraph');
            // [{ choice: index | null (time up / not an answer), right: bool, ms: after the start }]
            $table->json('answers')->nullable()->after('questions');
        });

        $now = now();
        DB::table('settings')->insertOrIgnore([
            'key' => self::SETTING,
            'name' => 'Typing Fight question time (seconds)',
            'type' => 'int',
            'value' => '15',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        (new GameTopicQuestionSeeder)->run();
    }

    public function down(): void
    {
        DB::table('settings')->where('key', self::SETTING)->delete();
        Schema::table('typing_fight_games', function (Blueprint $table) {
            $table->dropColumn(['questions', 'answers']);
        });
        Schema::dropIfExists('game_topic_questions');
    }
};
