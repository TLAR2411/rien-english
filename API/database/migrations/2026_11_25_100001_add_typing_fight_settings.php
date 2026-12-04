<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Typing Fight game (T79): Admin → Settings rows the owner can change.
 * - on / off for everyone
 * - round time in seconds
 * - computer speed (words a minute) for Easy, Normal and Hard
 */
return new class extends Migration
{
    private const SETTINGS = [
        ['typing_fight_enabled', 'Typing Fight game on', 'bool', '1'],
        ['typing_fight_round_seconds', 'Typing Fight round time (seconds)', 'int', '90'],
        ['typing_fight_cpu_easy_wpm', 'Typing Fight computer speed: Easy (words a minute)', 'int', '20'],
        ['typing_fight_cpu_normal_wpm', 'Typing Fight computer speed: Normal (words a minute)', 'int', '30'],
        ['typing_fight_cpu_hard_wpm', 'Typing Fight computer speed: Hard (words a minute)', 'int', '45'],
    ];

    public function up(): void
    {
        $now = now();
        DB::table('settings')->insertOrIgnore(array_map(fn (array $s) => [
            'key' => $s[0],
            'name' => $s[1],
            'type' => $s[2],
            'value' => $s[3],
            'created_at' => $now,
            'updated_at' => $now,
        ], self::SETTINGS));
    }

    public function down(): void
    {
        DB::table('settings')->whereIn('key', array_column(self::SETTINGS, 0))->delete();
    }
};
