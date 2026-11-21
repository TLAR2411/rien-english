<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "My words" (T70): lesson words a student saved with ⭐.
 * users.id is a MEDIUMINT, so the user column uses unsignedMediumInteger.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saved_words', function (Blueprint $table) {
            $table->id();
            $table->unsignedMediumInteger('user_id');
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreignId('lesson_word_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'lesson_word_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_words');
    }
};
