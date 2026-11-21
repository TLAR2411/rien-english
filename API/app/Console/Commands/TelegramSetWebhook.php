<?php

namespace App\Console\Commands;

use App\Services\Telegram\TelegramBotApi;
use Illuminate\Console\Command;

/**
 * Run once on the real server (T72): tells Telegram to send the student bot's
 * messages to APP_URL/api/telegram/student-bot, with our secret.
 */
class TelegramSetWebhook extends Command
{
    protected $signature = 'telegram:set-webhook';

    protected $description = 'Send the student bot\'s messages to this server (needs an https APP_URL)';

    public function handle(TelegramBotApi $api): int
    {
        $secret = (string) config('services.telegram_student.webhook_secret');
        $url = rtrim((string) config('app.url'), '/').route('telegram.student-bot', absolute: false);

        if (! $api->isConfigured() || $secret === '') {
            $this->error('Set TELEGRAM_STUDENT_BOT_TOKEN, TELEGRAM_STUDENT_BOT_USERNAME and TELEGRAM_STUDENT_WEBHOOK_SECRET in .env first.');

            return self::FAILURE;
        }

        if (! str_starts_with($url, 'https://')) {
            $this->error("Telegram needs an https address, but APP_URL gives {$url}. On this computer use `php artisan telegram:poll`.");

            return self::FAILURE;
        }

        if (! $api->setWebhook($url, $secret)) {
            $this->error('Telegram said no. See storage/logs for the reason.');

            return self::FAILURE;
        }

        $this->info("Done: Telegram now sends the bot's messages to {$url}");

        return self::SUCCESS;
    }
}
