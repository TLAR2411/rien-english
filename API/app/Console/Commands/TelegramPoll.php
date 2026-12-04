<?php

namespace App\Console\Commands;

use App\Services\Telegram\StudentBot;
use App\Services\Telegram\TelegramBotApi;
use Illuminate\Console\Command;

/**
 * Local testing of the student bot (T72), when Telegram cannot reach this computer:
 * reads the bot's new messages again and again, and handles them like the webhook does.
 * Stop with Ctrl+C. On the real server use `telegram:set-webhook` instead.
 */
class TelegramPoll extends Command
{
    protected $signature = 'telegram:poll {--once : Read the new messages one time, then stop}';

    protected $description = 'Local testing: read the student bot\'s messages (no webhook needed)';

    public function handle(TelegramBotApi $api, StudentBot $bot): int
    {
        if (! $api->isConfigured()) {
            $this->error('Set TELEGRAM_STUDENT_BOT_TOKEN and TELEGRAM_STUDENT_BOT_USERNAME in .env first.');

            return self::FAILURE;
        }

        // Telegram gives messages to a webhook OR to getUpdates, not both
        $api->deleteWebhook();
        $this->info('Reading the bot\'s messages… (Ctrl+C to stop)');

        $offset = 0;
        do {
            $updates = $api->getUpdates($offset, $this->option('once') ? 0 : 25);
            foreach ($updates as $update) {
                $offset = $update['update_id'] + 1;
                $bot->handle($update);
                $this->line('Handled: '.(data_get($update, 'message.text') ?? '(no text)'));
            }
            if (! $updates && ! $this->option('once')) {
                sleep(2); // nothing new (or no internet): wait a little before asking again
            }
        } while (! $this->option('once'));

        return self::SUCCESS;
    }
}
