<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The topic of a writing lesson ("Write a paragraph about your favourite food.").
 * The lesson text teaches (how to write, an example); this is what the student writes about.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lessons', function (Blueprint $table) {
            $table->text('writing_prompt')->nullable()->after('transcript');
        });
    }

    public function down(): void
    {
        Schema::table('lessons', function (Blueprint $table) {
            $table->dropColumn('writing_prompt');
        });
    }
};
