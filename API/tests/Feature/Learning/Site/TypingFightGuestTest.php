<?php

namespace Tests\Feature\Learning\Site;

use App\Models\Core\Setting;
use App\Models\Learning\GameTopic;
use App\Models\Learning\TypingFightGame;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** T83 — visitors can try Typing Fight against the computer without login; nothing is saved. */
class TypingFightGuestTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/web/site/games/typing-fight';

    public function test_a_visitor_sees_the_topics_and_settings_without_login(): void
    {
        $this->getJson(self::URL)
            ->assertOk()
            ->assertJsonPath('data.topics.0.name_en', 'Animals')
            ->assertJsonCount(10, 'data.topics')
            ->assertJsonPath('data.round_seconds', 90)
            ->assertJsonPath('data.cpu_wpm.normal', 30)
            ->assertJsonMissingPath('data.best');
    }

    public function test_a_visitor_gets_a_round_of_the_topic_and_the_computers_moves(): void
    {
        $fruits = GameTopic::where('name_en', 'Fruits')->firstOrFail();

        $data = $this->postJson(self::URL, ['topic' => $fruits->id, 'speed' => 'easy'])->assertOk()->json('data');

        $words = collect($data['words'])->pluck('word');
        $this->assertEqualsCanonicalizing($fruits->words()->pluck('word')->all(), $words->all());
        $this->assertSame($fruits->id, $data['topic']);
        $this->assertSame(90, $data['round_seconds']);
        $this->assertNotEmpty($data['cpu']['moves']);
        $this->assertCount($words->count(), $data['cpu']['words']);
        $this->assertArrayNotHasKey('id', $data, 'a visitor round has no saved game');
    }

    public function test_nothing_is_saved_for_a_visitor(): void
    {
        $this->postJson(self::URL, ['speed' => 'normal'])->assertOk();

        $this->assertSame(0, TypingFightGame::count());
    }

    public function test_a_bad_topic_or_speed_is_refused(): void
    {
        $this->postJson(self::URL, ['topic' => 99999, 'speed' => 'normal'])->assertUnprocessable()->assertJsonValidationErrors('topic');
        $this->postJson(self::URL, ['speed' => 'turbo'])->assertUnprocessable()->assertJsonValidationErrors('speed');
    }

    public function test_the_game_turned_off_in_admin_settings_is_closed_for_visitors_too(): void
    {
        Setting::where('key', 'typing_fight_enabled')->update(['value' => '0']);

        $this->getJson(self::URL)->assertNotFound();
        $this->postJson(self::URL, ['speed' => 'normal'])->assertNotFound();
    }

    public function test_a_visitor_cannot_send_a_result(): void
    {
        $this->postJson('/api/web/student/games/typing-fight/1/finish', ['keys' => []])->assertUnauthorized();
    }
}
