<?php

namespace App\Services\Telegram;

use App\Models\Core\Setting;
use App\Models\User;
use App\Services\Learning\MistakeBook;
use App\Services\Learning\Motivation;
use App\Services\Learning\WordReviewer;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Daily reminder on Telegram (T73). `reminders:telegram` runs every 5 minutes (routes/console.php);
 * once today's reminder time has come, students who connected Telegram, keep reminders on,
 * and have not learned yet today get ONE short message: streak, words to review,
 * mistakes to practise, and a button to continue.
 *
 * Admin → Settings: "Student reminders on Telegram" (on / off) and "Student reminder time" (Cambodia time).
 */
class DailyReminder
{
    public const DEFAULT_TIME = '19:00';

    /** Bot texts per language (unknown language: Khmer). :name, :days, :count and :app (the site name) are filled in. */
    private const TEXT = [
        'en' => [
            'hello' => 'Hi :name 👋',
            'streak' => '🔥 Your streak: :days days. Learn today to keep it!',
            'start' => '📚 Just 5 minutes of English today?',
            'words' => '⭐ :count words to review today',
            'mistakes' => '🔁 :count mistakes to practice',
            'button' => 'Continue learning',
            'off' => 'Turn reminders off: :app → Me.',
        ],
        'km' => [
            'hello' => 'សួស្តី :name 👋',
            'streak' => '🔥 ការរៀនជាប់គ្នា :days ថ្ងៃ។ រៀនថ្ងៃនេះ ដើម្បីរក្សាវាទុក!',
            'start' => '📚 រៀនអង់គ្លេសតែ ៥ នាទីថ្ងៃនេះ?',
            'words' => '⭐ ពាក្យ :count ត្រូវរំលឹកថ្ងៃនេះ',
            'mistakes' => '🔁 កំហុស :count ត្រូវហាត់',
            'button' => 'បន្តការរៀន',
            'off' => 'បិទការរំលឹក៖ :app → ខ្ញុំ។',
        ],
    ];

    public function __construct(
        private TelegramBotApi $api,
        private Motivation $motivation,
        private WordReviewer $words,
        private MistakeBook $mistakes,
    ) {}

    /** Admin → Settings: reminders on for everyone? */
    public function isOn(): bool
    {
        $value = Setting::where('key', 'student_reminder_enabled')->value('value');

        return $this->api->isConfigured() && ($value === null || $value === '1');
    }

    /** Admin → Settings: the reminder time, 'HH:MM' (Cambodia time). */
    public function time(): string
    {
        $value = (string) Setting::where('key', 'student_reminder_time')->value('value');

        return preg_match('/^\d{2}:\d{2}/', $value) ? substr($value, 0, 5) : self::DEFAULT_TIME;
    }

    /** Is it time to send today's reminders? (the time has come, and the day is not over) */
    public function isTime(CarbonInterface $now): bool
    {
        return $now->format('H:i') >= $this->time();
    }

    /**
     * Send today's reminders. Every student gets at most one a day (users.last_reminded_on).
     *
     * @return int how many were sent
     */
    public function sendAll(): int
    {
        $sent = 0;

        $this->waiting()->chunkById(200, function (Collection $students) use (&$sent) {
            $learned = array_flip($this->motivation->learnedToday($students->modelKeys()));

            foreach ($students as $student) {
                if (! isset($learned[$student->id]) && $this->send($student)) {
                    $sent++;
                }
                // Learned already, or sent (or Telegram said no): nothing more today
                $student->forceFill(['last_reminded_on' => today()])->saveQuietly();
                usleep(50_000); // Telegram allows about 30 messages a second
            }
        });

        return $sent;
    }

    /** One reminder to one student now (also used by `reminders:telegram --test`). */
    public function send(User $student): bool
    {
        $text = $this->texts($student->locale);
        $streak = $this->motivation->streak($student)['current'];
        $words = $this->words->dueCount($student);
        $mistakes = $this->mistakes->count($student);

        $lines = [
            str_replace(':name', e($student->name_en ?: $student->name_kh ?: $student->username), $text['hello']),
            $streak > 0 ? str_replace(':days', (string) $streak, $text['streak']) : $text['start'],
            $words > 0 ? str_replace(':count', (string) $words, $text['words']) : null,
            $mistakes > 0 ? str_replace(':count', (string) $mistakes, $text['mistakes']) : null,
        ];

        $url = rtrim((string) config('app.frontend_url'), '/').'/student/dashboard';
        // Telegram buttons need https: on a computer without it, the link goes in the text
        $button = str_starts_with($url, 'https://') ? ['text' => $text['button'], 'url' => $url] : null;
        $off = str_replace(':app', e(config('app.name')), $text['off']);
        $message = implode("\n", array_filter($lines))."\n\n".($button ? '' : "{$url}\n")."<i>{$off}</i>";

        return $this->api->sendMessage($student->telegram_chat_id, $message, $button);
    }

    /** Connected students with reminders on who have not had today's reminder yet. */
    private function waiting(): Builder
    {
        return User::query()
            ->whereNotNull('telegram_chat_id')
            ->where('telegram_reminders', true)
            ->where('default_part', 'student')
            ->where('is_active', true)
            ->where(fn (Builder $query) => $query->whereNull('last_reminded_on')->orWhereDate('last_reminded_on', '<', today()));
    }

    private function texts(?string $locale): array
    {
        return self::TEXT[$locale] ?? self::TEXT['km'];
    }
}
