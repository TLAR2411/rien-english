<?php

use App\Models\Auth\Permission;
use App\Models\Auth\Role;
use Database\Seeders\Learning\GameTopicSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Game topics (T84): Typing Fight words by topic (Animals, Fruits…), managed in Admin → Game topics.
 * - game_topics: English + Khmer name, icon, order, on / off
 * - game_topic_words: the words (a–z, 2–12 letters) with their Khmer meaning
 * - permissions view / add / edit / delete-game-topics for admin + teacher (without touching their
 *   other permissions; new installs get them from PermissionSeeder + RoleSeeder)
 * - starter topics (GameTopicSeeder)
 */
return new class extends Migration
{
    private const PERMISSIONS = ['view', 'add', 'edit', 'delete'];

    public function up(): void
    {
        Schema::create('game_topics', function (Blueprint $table) {
            $table->id();
            $table->string('name_en', 60)->unique();
            $table->string('name_km', 60)->nullable();
            $table->string('icon', 40)->default('tabler-category');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('game_topic_words', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_topic_id')->constrained()->cascadeOnDelete();
            $table->string('word', 12);
            $table->string('meaning_km', 100);
            $table->string('meaning_en', 100)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['game_topic_id', 'word']);
        });

        // unguarded: `group` is not a fillable column of Laratrust's Permission model
        $ids = Permission::unguarded(fn () => collect(self::PERMISSIONS)->map(fn ($item) => Permission::updateOrCreate(
            ['name' => "{$item}-game-topics"],
            ['group' => 'game-topics', 'display_name' => $item],
        )->id)->all());

        Role::whereIn('name', ['admin', 'teacher'])->get()->each(function (Role $role) use ($ids) {
            $role->permissions()->syncWithoutDetaching($ids);
            $role->flushCache();
        });

        (new GameTopicSeeder)->run();
    }

    public function down(): void
    {
        Permission::where('group', 'game-topics')->get()->each(function (Permission $permission) {
            $permission->roles()->detach();
            $permission->delete();
        });
        Schema::dropIfExists('game_topic_words');
        Schema::dropIfExists('game_topics');
    }
};
