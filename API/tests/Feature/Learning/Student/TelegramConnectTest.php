<?php

namespace Tests\Feature\Learning\Student;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Laravel\Passport\Passport;
use Tests\TestCase;

/** T72 — Connect Telegram: a one-time link, /start <code> connects, /stop and Disconnect remove it. Telegram is faked. */
class TelegramConnectTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'test-webhook-secret';

    private User $student;

    /** What the fake Telegram gives for the next getUpdates (then nothing). */
    private array $updates = [];

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.telegram_student.token' => '123:TEST-TOKEN',
            'services.telegram_student.username' => 'OlloBot',
            'services.telegram_student.webhook_secret' => self::SECRET,
        ]);
        // A fake Telegram: every call says ok; getUpdates gives $this->updates once
        Http::fake(function (Request $request) {
            if (! str_ends_with($request->url(), '/getUpdates')) {
                return Http::response(['ok' => true, 'result' => true]);
            }
            [$updates, $this->updates] = [$this->updates, []];

            return Http::response(['ok' => true, 'result' => $updates]);
        });

        $this->seedRoles();
        $this->student = $this->userWithRole('student');
        $this->student->forceFill(['name_en' => 'Dara', 'locale' => 'en'])->saveQuietly();
    }

    /** The code from a new "Connect Telegram" link. */
    private function newCode(): string
    {
        Passport::actingAs($this->student);
        $url = $this->postJson('/api/web/student/telegram/link')->assertCreated()->json('data.url');
        $this->assertStringStartsWith('https://t.me/OlloBot?start=', $url);

        return substr($url, strlen('https://t.me/OlloBot?start='));
    }

    /** Telegram sends a message from a private chat to our webhook. */
    private function telegramSends(string $text, int $chatId = 555001, string $secret = self::SECRET, string $type = 'private'): TestResponse
    {
        return $this->postJson('/api/telegram/student-bot', [
            'update_id' => random_int(1, 1_000_000),
            'message' => ['message_id' => 1, 'text' => $text, 'chat' => ['id' => $chatId, 'type' => $type]],
        ], ['X-Telegram-Bot-Api-Secret-Token' => $secret]);
    }

    private function assertBotSaid(string $part, int $chatId = 555001): void
    {
        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/sendMessage')
            && $request['chat_id'] === (string) $chatId
            && str_contains($request['text'], $part));
    }

    public function test_guests_and_staff_cannot_use_it(): void
    {
        $this->getJson('/api/web/student/telegram')->assertUnauthorized();
        $this->postJson('/api/web/student/telegram/link')->assertUnauthorized();

        Passport::actingAs($this->userWithRole('teacher'));
        $this->postJson('/api/web/student/telegram/link')->assertForbidden();
    }

    public function test_start_with_the_code_connects_the_student(): void
    {
        $code = $this->newCode();
        $this->getJson('/api/web/student/telegram')->assertJsonPath('data.connected', false)
            ->assertJsonPath('data.enabled', true)->assertJsonPath('data.bot_username', 'OlloBot');

        $this->telegramSends("/start {$code}")->assertOk()->assertJsonPath('ok', true);

        $this->assertSame('555001', $this->student->refresh()->telegram_chat_id);
        $this->assertNotNull($this->student->telegram_connected_at);
        $this->assertBotSaid('Connected! Hi Dara');
        $this->getJson('/api/web/student/telegram')->assertJsonPath('data.connected', true);
        // The chat id is never sent to the browser
        $this->assertStringNotContainsString('555001', $this->getJson('/api/web/student/telegram')->getContent());
    }

    public function test_a_code_works_only_once(): void
    {
        $code = $this->newCode();
        $this->telegramSends("/start {$code}");

        $this->telegramSends("/start {$code}", chatId: 555002)->assertOk();

        $this->assertSame('555001', $this->student->refresh()->telegram_chat_id);
        $this->assertBotSaid('old or already used', 555002);
    }

    public function test_a_wrong_or_old_code_does_nothing(): void
    {
        $code = $this->newCode();

        $this->telegramSends('/start '.str_repeat('x', 32))->assertOk();
        $this->assertNull($this->student->refresh()->telegram_chat_id);

        $this->travel(16)->minutes(); // links work 15 minutes
        $this->telegramSends("/start {$code}")->assertOk();
        $this->assertNull($this->student->refresh()->telegram_chat_id);
        $this->assertBotSaid('old or already used');
    }

    public function test_group_chats_are_ignored(): void
    {
        $code = $this->newCode();

        $this->telegramSends("/start {$code}", chatId: -100200, type: 'group')->assertOk();

        $this->assertNull($this->student->refresh()->telegram_chat_id);
        Http::assertNothingSent();
    }

    public function test_messages_without_our_secret_are_refused(): void
    {
        $code = $this->newCode();

        $this->telegramSends("/start {$code}", secret: 'wrong')->assertForbidden();
        $this->postJson('/api/telegram/student-bot', ['update_id' => 1])->assertForbidden();

        $this->assertNull($this->student->refresh()->telegram_chat_id);
    }

    public function test_stop_in_telegram_disconnects(): void
    {
        $this->telegramSends('/start '.$this->newCode());

        $this->telegramSends('/stop')->assertOk();

        $this->assertNull($this->student->refresh()->telegram_chat_id);
        $this->assertBotSaid('Disconnected');
    }

    public function test_disconnect_in_me(): void
    {
        $this->telegramSends('/start '.$this->newCode());

        $this->deleteJson('/api/web/student/telegram')->assertOk()->assertJsonPath('data.connected', false);

        $this->assertNull($this->student->refresh()->telegram_chat_id);
    }

    public function test_one_chat_belongs_to_one_student(): void
    {
        $this->telegramSends('/start '.$this->newCode());

        $other = $this->userWithRole('student');
        Passport::actingAs($other);
        $url = $this->postJson('/api/web/student/telegram/link')->json('data.url');
        $this->telegramSends('/start '.substr($url, -32));

        $this->assertSame('555001', $other->refresh()->telegram_chat_id);
        $this->assertNull($this->student->refresh()->telegram_chat_id);
    }

    public function test_other_messages_get_help_in_both_languages(): void
    {
        $this->telegramSends('hello')->assertOk();

        $this->assertBotSaid('Me → Connect Telegram');
        $this->assertBotSaid('ភ្ជាប់ Telegram');
    }

    public function test_the_bot_says_the_site_name_from_app_name(): void
    {
        config(['app.name' => 'Ollo & Friends']);

        $this->telegramSends('hello')->assertOk();
        $this->telegramSends('/start '.$this->newCode())->assertOk();

        // HTML messages: the name is escaped
        $this->assertBotSaid('open Ollo &amp; Friends → Me → Connect Telegram');
        $this->assertBotSaid('Ollo &amp; Friends will send you a short reminder');
        Http::assertNotSent(fn (Request $request) => str_contains((string) $request['text'], 'Rien'));
    }

    public function test_without_a_bot_the_feature_is_off(): void
    {
        config(['services.telegram_student.token' => null]);
        Passport::actingAs($this->student);

        $this->getJson('/api/web/student/telegram')->assertOk()->assertJsonPath('data.enabled', false)
            ->assertJsonPath('data.bot_username', null);
        $this->postJson('/api/web/student/telegram/link')->assertNotFound();
        $this->telegramSends('/start '.str_repeat('a', 32))->assertNotFound();
    }

    public function test_set_webhook_needs_https(): void
    {
        config(['app.url' => 'http://learning-english.test']);
        $this->artisan('telegram:set-webhook')->assertFailed();

        config(['app.url' => 'https://ollo.example']);
        $this->artisan('telegram:set-webhook')->assertSuccessful();

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/setWebhook')
            && $request['url'] === 'https://ollo.example/api/telegram/student-bot'
            && $request['secret_token'] === self::SECRET);
    }

    public function test_poll_handles_new_messages(): void
    {
        $this->updates = [[
            'update_id' => 7,
            'message' => ['text' => '/start '.$this->newCode(), 'chat' => ['id' => 555001, 'type' => 'private']],
        ]];

        $this->artisan('telegram:poll --once')->assertSuccessful();

        $this->assertSame('555001', $this->student->refresh()->telegram_chat_id);
    }
}
