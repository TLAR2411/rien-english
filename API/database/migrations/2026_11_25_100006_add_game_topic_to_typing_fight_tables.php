<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Typing Fight by topic (T85): a game and a friend room remember their topic (Animals, Fruits…).
 * Empty = "Mixed — all topics". The old level_id columns stay (games played before T85).
 */
return new class extends Migration
{
    private const TABLES = ['typing_fight_games', 'fight_rooms'];

    public function up(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->foreignId('game_topic_id')->nullable()->after('level_id')->constrained()->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropConstrainedForeignId('game_topic_id');
            });
        }
    }
};
