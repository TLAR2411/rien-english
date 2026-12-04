<?php

namespace App\Services\Telegram;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Talks to the Telegram Bot API for the student bot (config services.telegram_student).
 * Tests use Http::fake(), so they never call the real Telegram.
 */
class TelegramBotApi
{
    public function isConfigured(): bool
    {
        return filled(config('services.telegram_student.token')) && filled(config('services.telegram_student.username'));
    }

    /**
     * A text message to one chat. False when Telegram said no (e.g. the student blocked the bot).
     * $button = ['text' => …, 'url' => …]: one link button under the message (Telegram needs an https URL).
     */
    public function sendMessage(string $chatId, string $text, ?array $button = null): bool
    {
        return $this->call('sendMessage', array_filter([
            'chat_id' => $chatId,
            'text' => $text,
            'parse_mode' => 'HTML',
            'disable_web_page_preview' => true,
            'reply_markup' => $button ? ['inline_keyboard' => [[$button]]] : null,
        ])) !== null;
    }

    /** New messages for the bot (local testing without a webhook). */
    public function getUpdates(int $offset, int $waitSeconds = 25): array
    {
        return $this->call('getUpdates', ['offset' => $offset, 'timeout' => $waitSeconds], $waitSeconds + 10) ?? [];
    }

    /** Tell Telegram where to send the bot's messages (the server's webhook URL). */
    public function setWebhook(string $url, string $secret): bool
    {
        return $this->call('setWebhook', [
            'url' => $url,
            'secret_token' => $secret,
            'allowed_updates' => ['message'],
        ]) !== null;
    }

    /** Stop sending messages to a webhook (needed before getUpdates works). */
    public function deleteWebhook(): bool
    {
        return $this->call('deleteWebhook') !== null;
    }

    /** One Bot API method. Returns Telegram's `result`, or null when it failed (the failure is logged). */
    private function call(string $method, array $params = [], int $timeout = 10): mixed
    {
        $token = config('services.telegram_student.token');

        try {
            $response = Http::timeout($timeout)->asJson()->post("https://api.telegram.org/bot{$token}/{$method}", $params);
        } catch (Throwable $error) {
            // The error text can hold the URL: never write the token to the log
            Log::warning("Telegram {$method} failed: ".str_replace((string) $token, '***', $error->getMessage()));

            return null;
        }

        if (! $response->successful() || ! $response->json('ok')) {
            Log::warning("Telegram {$method} failed: HTTP {$response->status()} {$response->json('description')}");

            return null;
        }

        return $response->json('result');
    }
}
