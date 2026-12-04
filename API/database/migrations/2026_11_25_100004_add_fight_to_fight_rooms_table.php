<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Typing Fight with a friend (T82): the fight inside a room.
 * - words: the same words for both players, in order
 * - state: each player's ready / health / next word / clean words / numbers (changed under a row lock)
 * - started_at: when the round starts (after the 3-2-1 countdown), finished_at / winner_id at the end
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fight_rooms', function (Blueprint $table) {
            $table->foreignId('level_id')->nullable()->after('guest_id')->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('round_seconds')->nullable()->after('status');
            $table->json('words')->nullable()->after('round_seconds');
            $table->json('state')->nullable()->after('words');
            $table->timestamp('started_at', 3)->nullable()->after('state');
            $table->timestamp('finished_at')->nullable()->after('started_at');
            $table->unsignedMediumInteger('winner_id')->nullable()->after('finished_at');
            $table->foreign('winner_id')->references('id')->on('users')->nullOnDelete();
            $table->boolean('knock_out')->default(false)->after('winner_id');
        });
    }

    public function down(): void
    {
        Schema::table('fight_rooms', function (Blueprint $table) {
            $table->dropForeign(['level_id']);
            $table->dropForeign(['winner_id']);
            $table->dropColumn(['level_id', 'round_seconds', 'words', 'state', 'started_at', 'finished_at', 'winner_id', 'knock_out']);
        });
    }
};
