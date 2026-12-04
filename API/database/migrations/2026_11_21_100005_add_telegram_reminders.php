<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Daily reminder on Telegram (T73).
 * - users.telegram_reminders: the student wants the daily reminder (Me → switch).
 * - users.last_reminded_on: the day of the last reminder (never two in one day).
 * - Admin → Settings: reminders on/off for everyone, and the time (Cambodia time).
 */
return new class extends Migration
{
    private const SETTINGS = ['student_reminder_enabled', 'student_reminder_time'];

    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('telegram_reminders')->default(true)->after('telegram_connected_at');
            $table->date('last_reminded_on')->nullable()->after('telegram_reminders');
        });

        $now = now();
        DB::table('settings')->insertOrIgnore([
            [
                'name' => 'Student reminders on Telegram',
                'key' => 'student_reminder_enabled',
                'type' => 'bool',
                'value' => '1',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Student reminder time (Cambodia time)',
                'key' => 'student_reminder_time',
                'type' => 'time',
                'value' => '19:00',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        DB::table('settings')->whereIn('key', self::SETTINGS)->delete();

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['telegram_reminders', 'last_reminded_on']);
        });
    }
};
