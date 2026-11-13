<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Report a mistake" (T40): a student or visitor tells us about a mistake
 * in a lesson or in one quiz question. Admins + teachers see them in the Reports inbox.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mistake_reports', function (Blueprint $table) {
            $table->id();
            // users.id is a MEDIUMINT. Empty = a visitor (not logged in).
            $table->unsignedMediumInteger('user_id')->nullable();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            // Empty = about the lesson itself; set = about this quiz question
            $table->foreignId('question_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('reason', 30);
            $table->text('message')->nullable();
            $table->string('status', 20)->default('open')->index();
            $table->unsignedMediumInteger('handled_by')->nullable();
            $table->foreign('handled_by')->references('id')->on('users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mistake_reports');
    }
};
