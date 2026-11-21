<?php

use Illuminate\Support\Facades\Schedule;

/*
| Scheduled tasks (T42). The server needs ONE cron line that runs every minute:
|   * * * * * cd /path/to/API && php artisan schedule:run >> /dev/null 2>&1
| (see DEPLOY.md). Times are server time (APP_TIMEZONE).
*/

// Copy of the database every night; old copies are deleted (config/backup.php)
Schedule::command('backup:database')->dailyAt(config('backup.daily_at'))->withoutOverlapping()->onOneServer();

// Delete old login tokens (expired / logged out) so the table stays small
Schedule::command('passport:purge')->daily();

// Daily reminder on Telegram (T73): checked every 5 minutes, sent once the time in
// Admin → Settings has come; at most one message a day to each student
Schedule::command('reminders:telegram')->everyFiveMinutes()->withoutOverlapping()->onOneServer();

// Background jobs (the AI writing check): run them every minute.
// A server with Supervisor can run `php artisan queue:work` instead (QUEUE_FROM_SCHEDULER=false).
if (config('queue.from_scheduler')) {
    Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=2')
        ->everyMinute()
        ->withoutOverlapping()
        ->runInBackground();
}
