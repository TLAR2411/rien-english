<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Speaking practice in the browser (T104): free scores from the browser's speech recognition.
 * - source: who scored the try — azure, fake (sample scores) or browser (words heard by the browser)
 * - fluency can be empty: the browser cannot judge smooth speaking
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('speaking_attempts', function (Blueprint $table) {
            $table->string('source', 10)->default('azure')->after('is_sample');
            $table->unsignedTinyInteger('fluency')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('speaking_attempts', function (Blueprint $table) {
            $table->dropColumn('source');
        });
    }
};
