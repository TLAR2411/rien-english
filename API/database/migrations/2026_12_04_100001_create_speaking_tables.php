<?php

use App\Models\Auth\Permission;
use App\Models\Auth\Role;
use Database\Seeders\Learning\SpeakingSentenceSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Speaking practice (T97): the student hears a sentence, records it, and gets a score for each word.
 * - speaking_sentences: the sentences to say (by level), with the Khmer meaning. Admin → Speaking.
 * - speaking_attempts: one row per recording that was scored (scores + each word's score).
 *   The recording itself is never kept.
 * - permissions view / add / edit / delete-speaking for admin + teacher
 * - starter sentences (SpeakingSentenceSeeder, only when the levels exist already)
 */
return new class extends Migration
{
    private const PERMISSIONS = ['view', 'add', 'edit', 'delete'];

    public function up(): void
    {
        Schema::create('speaking_sentences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('level_id')->nullable()->constrained()->nullOnDelete();
            $table->string('text', 200);
            $table->string('meaning_km', 300)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['level_id', 'is_active', 'sort_order']);
        });

        Schema::create('speaking_attempts', function (Blueprint $table) {
            $table->id();
            $table->unsignedMediumInteger('user_id'); // users.id is a medium integer
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreignId('speaking_sentence_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('score');
            $table->unsignedTinyInteger('accuracy');
            $table->unsignedTinyInteger('fluency');
            $table->unsignedTinyInteger('completeness');
            $table->json('words');
            $table->boolean('is_sample')->default(false);
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index(['user_id', 'speaking_sentence_id']);
        });

        // unguarded: `group` is not a fillable column of Laratrust's Permission model
        $ids = Permission::unguarded(fn () => collect(self::PERMISSIONS)->map(fn ($item) => Permission::updateOrCreate(
            ['name' => "{$item}-speaking"],
            ['group' => 'speaking', 'display_name' => $item],
        )->id)->all());

        Role::whereIn('name', ['admin', 'teacher'])->get()->each(function (Role $role) use ($ids) {
            $role->permissions()->syncWithoutDetaching($ids);
            $role->flushCache();
        });

        (new SpeakingSentenceSeeder)->run();
    }

    public function down(): void
    {
        Permission::where('group', 'speaking')->get()->each(function (Permission $permission) {
            $permission->roles()->detach();
            $permission->delete();
        });
        Schema::dropIfExists('speaking_attempts');
        Schema::dropIfExists('speaking_sentences');
    }
};
