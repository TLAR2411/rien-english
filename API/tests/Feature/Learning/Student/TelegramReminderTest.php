<?php

namespace Tests\Feature\Learning\Student;

use App\Models\Core\Setting;
use App\Models\Learning\Lesson;
use App\Models\Learning\LessonWord;
use App\Models\Learning\WordReview;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Laravel\Passport\Passport;
use Tests\TestCase;

/** T73 — daily reminder on Telegram: once a day, after the time in Settings, only to students who have not learned. */
class TelegramReminderTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-11-21 18:00:00'); // Cambodia time (app timezone)
        config([
            'services.telegram_student.token' => '123:TEST-TOKEN',
            'services.telegram_student.username' => 'OlloBot',
            'app.frontend_url' => 'https://ollo.example',
        ]);
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => true])]);

        $this->seedRoles();
        $this->student = $this->connectedStudent('555001', 'Dara');
    }

    private function connectedStudent(string $chatId, string $name, string $locale = 'en'): User
    {
        $student = $this->userWithRole('student');
        $student->forceFill([
            'name_en' => $name, 'locale' => $locale, 'default_part' => 'student',
            'telegram_chat_id' => $chatId, 'telegram_connected_at' => now(),
        ])->saveQuietly();

        return $student;
    }

    /** Messages the fake Telegram got, by chat id. */
    private function sentTo(string $chatId): array
    {
        return Http::recorded(fn (Request $request) => str_contains($request->url(), '/sendMessage') && $request['chat_id'] === $chatId)
            ->map(fn ($pair) => $pair[0]['text'])
            ->values()
            ->all();
    }

    private function runReminders(): void
    {
        $this->artisan('reminders:telegram')->assertSuccessful();
    }

    public function test_the_settings_rows_exist_with_7_pm(): void
    {
        $this->assertSame('19:00', Setting::where('key', 'student_reminder_time')->value('value'));
        $this->assertSame('1', Setting::where('key', 'student_reminder_enabled')->value('value'));
    }

    public function test_nothing_is_sent_before_the_time(): void
    {
        $this->runReminders();

        $this->assertSame([], $this->sentTo('555001'));
    }

    public function test_after_the_time_a_student_who_has_not_learned_gets_one_message(): void
    {
        $this->travelTo('2026-11-21 19:05:00');

        $this->runReminders();
        $this->runReminders(); // 5 minutes later: no second message

        $messages = $this->sentTo('555001');
        $this->assertCount(1, $messages);
        $this->assertStringContainsString('Hi Dara', $messages[0]);
        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/sendMessage')
            && $request['reply_markup']['inline_keyboard'][0][0]['url'] === 'https://ollo.example/student/dashboard');
        $this->assertSame('2026-11-21', $this->student->refresh()->last_reminded_on->toDateString());

        // The next day: again one message
        $this->travelTo('2026-11-22 19:00:00');
        $this->runReminders();
        $this->assertCount(2, $this->sentTo('555001'));
    }

    public function test_the_time_comes_from_settings(): void
    {
        Setting::where('key', 'student_reminder_time')->update(['value' => '17:30']);

        $this->runReminders(); // 18:00

        $this->assertCount(1, $this->sentTo('555001'));
    }

    public function test_reminders_off_in_settings_sends_nothing(): void
    {
        Setting::where('key', 'student_reminder_enabled')->update(['value' => '0']);
        $this->travelTo('2026-11-21 20:00:00');

        $this->runReminders();

        $this->assertSame([], $this->sentTo('555001'));
    }

    public function test_students_who_learned_today_get_nothing(): void
    {
        $word = LessonWord::factory()->for(Lesson::factory())->create();
        WordReview::create(['user_id' => $this->student->id, 'lesson_word_id' => $word->id, 'knew' => true]);
        $this->travelTo('2026-11-21 19:30:00');

        $this->runReminders();

        $this->assertSame([], $this->sentTo('555001'));
    }

    public function test_students_with_reminders_off_or_not_connected_get_nothing(): void
    {
        $this->student->forceFill(['telegram_reminders' => false])->saveQuietly();
        $notConnected = $this->userWithRole('student');
        $this->travelTo('2026-11-21 19:30:00');

        $this->runReminders();

        Http::assertNothingSent();
        $this->assertNull($notConnected->refresh()->last_reminded_on);
    }

    public function test_the_message_has_the_streak_and_the_words_to_review(): void
    {
        $word = LessonWord::factory()->for(Lesson::factory())->create();
        $this->student->savedWords()->create(['lesson_word_id' => $word->id, 'due_at' => '2026-11-21']);
        // Learned yesterday: a 1-day streak to keep
        WordReview::create(['user_id' => $this->student->id, 'lesson_word_id' => $word->id, 'knew' => true])
            ->forceFill(['created_at' => '2026-11-20 10:00:00'])->save();
        $this->travelTo('2026-11-21 19:30:00');

        $this->runReminders();

        $message = $this->sentTo('555001')[0];
        $this->assertStringContainsString('Your streak: 1 days', $message);
        $this->assertStringContainsString('1 words to review today', $message);
    }

    public function test_the_turn_off_line_says_the_site_name_from_app_name(): void
    {
        config(['app.name' => 'Ollo & Friends']);
        $this->connectedStudent('555002', 'Sokha', 'km');
        $this->travelTo('2026-11-21 19:30:00');

        $this->runReminders();

        $this->assertStringContainsString('<i>Turn reminders off: Ollo &amp; Friends → Me.</i>', $this->sentTo('555001')[0]);
        $this->assertStringContainsString('Ollo &amp; Friends → ខ្ញុំ', $this->sentTo('555002')[0]);
    }

    public function test_khmer_students_get_khmer(): void
    {
        $this->connectedStudent('555002', 'Sokha', 'km');
        $this->travelTo('2026-11-21 19:30:00');

        $this->runReminders();

        $this->assertStringContainsString('សួស្តី Sokha', $this->sentTo('555002')[0]);
    }

    public function test_test_option_sends_one_now(): void
    {
        $this->artisan('reminders:telegram', ['--test' => $this->student->username])->assertSuccessful();

        $this->assertCount(1, $this->sentTo('555001'));
        $this->assertNull($this->student->refresh()->last_reminded_on); // a test does not count

        $this->artisan('reminders:telegram', ['--test' => 'nobody-here'])->assertFailed();
    }

    public function test_a_student_turns_the_reminder_off_and_on_in_me(): void
    {
        Passport::actingAs($this->student);

        $this->getJson('/api/web/student/telegram')
            ->assertJsonPath('data.reminders', true)
            ->assertJsonPath('data.reminders_on', true)
            ->assertJsonPath('data.reminder_time', '19:00');

        $this->putJson('/api/web/student/telegram/reminders', ['reminders' => false])->assertOk()->assertJsonPath('data.reminders', false);
        $this->assertFalse($this->student->refresh()->telegram_reminders);

        $this->putJson('/api/web/student/telegram/reminders', ['reminders' => 'maybe'])->assertUnprocessable();
        $this->putJson('/api/web/student/telegram/reminders', ['reminders' => true])->assertJsonPath('data.reminders', true);
    }

    public function test_without_https_the_link_is_in_the_text(): void
    {
        config(['app.frontend_url' => 'http://localhost:5173']);
        $this->travelTo('2026-11-21 19:30:00');

        $this->runReminders();

        $this->assertStringContainsString('http://localhost:5173/student/dashboard', $this->sentTo('555001')[0]);
        Http::assertSent(fn (Request $request) => ! isset($request['reply_markup']));
    }
}
