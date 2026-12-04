<?php

namespace App\Services\Telegram;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The student Telegram bot (T72): connect a student's Telegram chat to their account.
 *
 * 1. In Me, "Connect Telegram" makes a one-time code (works config services.telegram_student.link_minutes)
 *    and opens t.me/<bot>?start=<code>.
 * 2. The student presses Start: Telegram sends "/start <code>" to our webhook (or `telegram:poll` locally).
 * 3. handle() finds the student by the code, saves the chat and says "Connected".
 * "/stop" in the chat (or Disconnect in Me) removes the chat again.
 */
class StudentBot
{
    private const CODE_KEY = 'telegram-link:';

    /** Bot messages, in the student's site language (unknown chat: both). :app = the site name (APP_NAME). */
    private const TEXT = [
        'connected' => [
            'en' => "✅ Connected! Hi :name.\n:app will send you a short reminder here on days you have not learned yet.\nSend /stop to disconnect.",
            'km' => "✅ បានភ្ជាប់រួចរាល់! សួស្តី :name។\n:app នឹងផ្ញើការរំលឹកខ្លីៗមកទីនេះ នៅថ្ងៃដែលអ្នកមិនទាន់បានរៀន។\nផ្ញើ /stop ដើម្បីផ្តាច់។",
        ],
        'bad_code' => [
            'en' => 'This link is old or already used. Open :app → Me → Connect Telegram to get a new one.',
            'km' => 'តំណនេះចាស់ ឬបានប្រើរួចហើយ។ បើក :app → ខ្ញុំ → ភ្ជាប់ Telegram ដើម្បីយកតំណថ្មី។',
        ],
        'help' => [
            'en' => 'Hi! To get reminders here, open :app → Me → Connect Telegram.',
            'km' => 'សួស្តី! ដើម្បីទទួលការរំលឹកនៅទីនេះ សូមបើក :app → ខ្ញុំ → ភ្ជាប់ Telegram។',
        ],
        'stopped' => [
            'en' => 'Disconnected. You will not get messages from :app any more. You can connect again in Me.',
            'km' => 'បានផ្តាច់ហើយ។ អ្នកនឹងមិនទទួលសារពី :app ទៀតទេ។ អ្នកអាចភ្ជាប់ម្តងទៀតនៅក្នុង ខ្ញុំ។',
        ],
    ];

    public function __construct(private TelegramBotApi $api, private DailyReminder $reminder) {}

    public function isEnabled(): bool
    {
        return $this->api->isConfigured();
    }

    /**
     * What Me shows: is the bot set up, is this student connected,
     * and the daily reminder (T73): the student's switch, on for everyone, the time.
     */
    public function status(User $student): array
    {
        return [
            'enabled' => $this->isEnabled(),
            'connected' => filled($student->telegram_chat_id),
            'connected_at' => $student->telegram_connected_at,
            'bot_username' => $this->isEnabled() ? config('services.telegram_student.username') : null,
            'reminders' => (bool) ($student->telegram_reminders ?? true),
            'reminders_on' => $this->reminder->isOn(),
            'reminder_time' => $this->reminder->time(),
        ];
    }

    /** Me → "Daily reminder" switch. */
    public function setReminders(User $student, bool $on): void
    {
        $student->forceFill(['telegram_reminders' => $on])->saveQuietly();
    }

    /** A one-time link that opens the bot; pressing Start there connects this student. */
    public function link(User $student): array
    {
        $code = Str::random(32); // letters and digits: allowed in a Telegram start link
        $expiresAt = now()->addMinutes(config('services.telegram_student.link_minutes'));
        Cache::put(self::CODE_KEY.$code, $student->id, $expiresAt);

        return [
            'url' => 'https://t.me/'.config('services.telegram_student.username')."?start={$code}",
            'expires_at' => $expiresAt,
        ];
    }

    /** Disconnect in Me: forget the chat. */
    public function disconnect(User $student): void
    {
        $empty = ['telegram_chat_id' => null, 'telegram_connected_at' => null];

        // Straight to the database (the account in memory may be older than a /start just now)
        User::whereKey($student->getKey())->update($empty);
        $student->forceFill($empty)->syncOriginalAttributes(array_keys($empty));
    }

    /**
     * One update from Telegram (webhook or `telegram:poll`). Only private chats count:
     * "/start <code>" connects, "/stop" disconnects, anything else gets a short help.
     */
    public function handle(array $update): void
    {
        $chat = data_get($update, 'message.chat');
        if (! is_array($chat) || ($chat['type'] ?? null) !== 'private' || ! isset($chat['id'])) {
            return;
        }

        $chatId = (string) $chat['id'];
        $text = trim((string) data_get($update, 'message.text', ''));

        if (preg_match('/^\/start(?:@\w+)?\s+([A-Za-z0-9]{32})$/', $text, $match)) {
            $this->connect($chatId, $match[1]);
        } elseif (preg_match('/^\/stop(?:@\w+)?$/', $text)) {
            $this->stop($chatId);
        } else {
            $this->reply($chatId, 'help', $this->studentOf($chatId)?->locale);
        }
    }

    private function connect(string $chatId, string $code): void
    {
        $studentId = Cache::pull(self::CODE_KEY.$code); // one time only
        $student = $studentId ? User::find($studentId) : null;

        if (! $student) {
            $this->reply($chatId, 'bad_code', $this->studentOf($chatId)?->locale);

            return;
        }

        DB::transaction(function () use ($student, $chatId) {
            // One chat = one student: a chat used by another account moves to this one
            User::where('telegram_chat_id', $chatId)->whereKeyNot($student->id)
                ->update(['telegram_chat_id' => null, 'telegram_connected_at' => null]);

            $student->forceFill(['telegram_chat_id' => $chatId, 'telegram_connected_at' => now()])->saveQuietly();
        });

        $name = e($student->name_en ?: $student->name_kh ?: $student->username);
        $this->reply($chatId, 'connected', $student->locale, ['name' => $name]);
    }

    private function stop(string $chatId): void
    {
        $student = $this->studentOf($chatId);
        $student && $this->disconnect($student);

        $this->reply($chatId, 'stopped', $student?->locale);
    }

    private function studentOf(string $chatId): ?User
    {
        return User::where('telegram_chat_id', $chatId)->first();
    }

    /** A bot message in the student's language: km / en, or both when unknown. :app = the site name. */
    private function reply(string $chatId, string $key, ?string $locale, array $replace = []): void
    {
        $texts = self::TEXT[$key];
        $text = isset($texts[$locale]) ? $texts[$locale] : $texts['km']."\n\n".$texts['en'];

        foreach ($replace + ['app' => e(config('app.name'))] as $name => $value) {
            $text = str_replace(":{$name}", $value, $text);
        }

        $this->api->sendMessage($chatId, $text);
    }
}
