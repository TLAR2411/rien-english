<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Typing Fight games (T80): one row per game.
 * Made when the fight starts (the words and the computer's moves are decided here, on the server).
 * Filled in when it ends: Laravel replays the keys the student typed and saves the result.
 * Only finished games (finished_at) count for the daily streak.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('typing_fight_games', function (Blueprint $table) {
            $table->id();
            $table->unsignedMediumInteger('user_id'); // users.id is a MEDIUMINT
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->string('mode', 10)->default('cpu'); // cpu | friend (T82)
            $table->unsignedMediumInteger('opponent_id')->nullable(); // the friend (T82)
            $table->foreign('opponent_id')->references('id')->on('users')->nullOnDelete();
            $table->foreignId('level_id')->nullable()->constrained()->nullOnDelete();
            $table->string('speed', 10)->nullable(); // computer speed: easy | normal | hard
            $table->unsignedSmallInteger('round_seconds');
            $table->json('words');      // the words to type, in order: [{ word, meaning_km, meaning_en }]
            $table->json('cpu_words')->nullable();   // the computer's words, in order
            $table->json('cpu_events')->nullable();  // the computer's moves: [[ms, 1 = right letter | 0 = wrong letter]]
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();

            // The result (worked out by Laravel)
            $table->string('result', 4)->nullable(); // win | lose | draw
            $table->boolean('knock_out')->default(false);
            $table->unsignedSmallInteger('seconds')->nullable();
            $table->unsignedSmallInteger('words_typed')->default(0);
            $table->unsignedSmallInteger('letters_right')->default(0);
            $table->unsignedSmallInteger('mistakes')->default(0);
            $table->unsignedTinyInteger('accuracy')->default(0); // % of letters typed right
            $table->unsignedSmallInteger('wpm')->default(0);     // words a minute (a word = 5 letters)
            $table->unsignedTinyInteger('hp_left')->nullable();
            $table->unsignedTinyInteger('opponent_hp_left')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'finished_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('typing_fight_games');
    }
};
