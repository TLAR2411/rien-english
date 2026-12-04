<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Telegram\DailyReminder;
use Illuminate\Console\Command;

/**
 * Daily reminder on Telegram (T73). The scheduler runs it every 5 minutes;
 * it only sends once the reminder time (Admin → Settings) has come, and at most
 * one message a day to each student.
 *
 *   php artisan reminders:telegram                 what the scheduler does
 *   php artisan reminders:telegram --test=dara     one reminder to this student now (username, email or id)
 */
class SendTelegramReminders extends Command
{
    protected $signature = 'reminders:telegram {--test= : Send one reminder now to this student (username, email or id), to try it}';

    protected $description = 'Send today\'s Telegram reminders to students who have not learned yet';

    public function handle(DailyReminder $reminder): int
    {
        if ($this->option('test')) {
            return $this->test($reminder, (string) $this->option('test'));
        }

        if (! $reminder->isOn()) {
            $this->line('Reminders are off (Admin → Settings), or the Telegram bot is not set up.');

            return self::SUCCESS;
        }

        if (! $reminder->isTime(now())) {
            $this->line("Not yet: reminders go out from {$reminder->time()}.");

            return self::SUCCESS;
        }

        $this->info('Reminders sent: '.$reminder->sendAll());

        return self::SUCCESS;
    }

    private function test(DailyReminder $reminder, string $who): int
    {
        $student = User::where('username', $who)
            ->orWhere('email', $who)
            ->when(ctype_digit($who), fn ($query) => $query->orWhere('id', (int) $who))
            ->first();

        if (! $student?->telegram_chat_id) {
            $this->error($student ? 'This student has not connected Telegram yet (Me → Telegram → Connect).' : 'No user found.');

            return self::FAILURE;
        }

        if (! $reminder->send($student)) {
            $this->error('Telegram said no. See storage/logs for the reason.');

            return self::FAILURE;
        }

        $this->info("Sent a test reminder to {$student->username}.");

        return self::SUCCESS;
    }
}
