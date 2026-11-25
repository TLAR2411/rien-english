<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Typing Fight with a friend (T81): a room two students share, joined with a 6-letter code.
 * Only the two players of a room may join its live channel (presence-fight.{code}).
 * T82 adds the fight itself (level, words, health of each player, winner).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fight_rooms', function (Blueprint $table) {
            $table->id();
            $table->string('code', 6)->unique(); // e.g. KX7P2Q — shared with the friend
            $table->unsignedMediumInteger('host_id'); // users.id is a MEDIUMINT
            $table->foreign('host_id')->references('id')->on('users')->cascadeOnDelete();
            $table->unsignedMediumInteger('guest_id')->nullable();
            $table->foreign('guest_id')->references('id')->on('users')->nullOnDelete();
            $table->string('status', 10)->default('waiting'); // waiting | playing | finished
            $table->timestamp('expires_at'); // the room closes after this (config learning.typing_fight.room_minutes)
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fight_rooms');
    }
};
