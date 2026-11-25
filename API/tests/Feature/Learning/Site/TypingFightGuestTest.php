<?php

namespace Tests\Feature\Learning\Site;

use App\Models\Core\Setting;
use App\Models\Learning\Course;
use App\Models\Learning\Lesson;
use App\Models\Learning\LessonWord;
use App\Models\Learning\Level;
use App\Models\Learning\TypingFightGame;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** T83 — visitors can try Typing Fight against the computer without login; nothing is saved. */
class TypingFightGuestTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/web/site/games/typing-fight';

    protected function setUp(): void
    {
        parent::setUp();
        $a1 = Level::factory()->create(['code' => 'A1', 'sort_order' => 1]);
        Level::factory()->create(['code' => 'A2', 'sort_order' => 2]);

        $lesson = Lesson::factory()->for(Course::factory()->for($a1))->create();
        LessonWord::factory()->for($lesson)->create(['word' => 'elephant', 'meaning_km' => 'ដំរី']);
        $draft = Lesson::factory()->for(Course::factory()->for($a1))->draft()->create();
        LessonWord::factory()->for($draft)->create(['word' => 'secret', 'meaning_km' => 'x']);
    }

    public function test_a_visitor_sees_the_levels_and_settings_without_login(): void
    {
        $this->getJson(self::URL)
            ->assertOk()
            ->assertJsonPath('data.level', 'A1')
            ->assertJsonPath('data.levels.0.code', 'A1')
            ->assertJsonPath('data.levels.1.code', 'A2')
            ->assertJsonPath('data.round_seconds', 90)
            ->assertJsonPath('data.cpu_wpm.normal', 30)
            ->assertJsonMissingPath('data.best');
    }

    public function test_a_visitor_gets_a_round_with_published_words_and_the_computers_moves(): void
    {
        $data = $this->postJson(self::URL, ['level' => 'A1', 'speed' => 'easy'])->assertOk()->json('data');

        $words = collect($data['words'])->pluck('word');
        $this->assertContains('elephant', $words);
        $this->assertNotContains('secret', $words);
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

    public function test_a_bad_level_or_speed_is_refused(): void
    {
        $this->postJson(self::URL, ['level' => 'Z9', 'speed' => 'normal'])->assertUnprocessable()->assertJsonValidationErrors('level');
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
