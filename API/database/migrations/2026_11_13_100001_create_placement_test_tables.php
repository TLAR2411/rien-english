<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Placement test (T38): mixed questions A1 → B1 that suggest a starting level.
 * Kept apart from lesson quizzes, so it never counts in "My Quizzes" or progress numbers.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('placement_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('level_id')->constrained()->cascadeOnDelete(); // the level this question checks
            $table->string('type', 30); // App\Enums\QuestionType
            $table->text('prompt');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('placement_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('placement_question_id')->constrained()->cascadeOnDelete();
            $table->string('text');
            $table->boolean('is_correct')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('placement_results', function (Blueprint $table) {
            $table->id();
            $table->unsignedMediumInteger('user_id'); // users.id is a medium integer
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreignId('level_id')->nullable()->constrained()->nullOnDelete(); // suggested level
            $table->unsignedSmallInteger('score');
            $table->unsignedSmallInteger('total');
            $table->json('levels'); // [{ code, correct, total, percent, passed }] per tested level
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('placement_results');
        Schema::dropIfExists('placement_options');
        Schema::dropIfExists('placement_questions');
    }
};
