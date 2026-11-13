<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Level certificates (T39): a student who finished every published lesson of a level
 * gets one. Saved once, so it stays even when new lessons are added later.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certificates', function (Blueprint $table) {
            $table->id();
            $table->unsignedMediumInteger('user_id'); // users.id is a MEDIUMINT
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreignId('level_id')->constrained()->cascadeOnDelete();
            $table->string('code', 32)->unique(); // shown on the certificate, e.g. RIEN-A1-7KQ2MX
            $table->timestamp('issued_at');
            $table->timestamps();

            $table->unique(['user_id', 'level_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificates');
    }
};
