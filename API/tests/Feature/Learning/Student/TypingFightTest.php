<?php

namespace Tests\Feature\Learning\Student;

use App\Models\Core\Setting;
use App\Models\Learning\Course;
use App\Models\Learning\Lesson;
use App\Models\Learning\LessonWord;
use App\Models\Learning\Level;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

/** T79 — Typing Fight game: words from published lessons of a level, and the game settings. */
class TypingFightTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/web/student/games/typing-fight';

    private User $student;

    private Level $a1;

    private Level $a2;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        $this->student = $this->userWithRole('student');
        $this->a1 = Level::factory()->create(['code' => 'A1', 'sort_order' => 1]);
        $this->a2 = Level::factory()->create(['code' => 'A2', 'sort_order' => 2]);
    }

    /** A lesson at a level with these words (published unless $draft). */
    private function lessonWith(Level $level, array $words, bool $draft = false, bool $draftCourse = false): Lesson
    {
        $course = Course::factory()->for($level)->create($draftCourse ? ['status' => 'draft'] : []);
        $lesson = Lesson::factory()->for($course)->create($draft ? ['status' => 'draft'] : []);
        foreach ($words as $word => $km) {
            LessonWord::factory()->for($lesson)->create(['word' => $word, 'meaning_km' => $km, 'meaning_en' => null]);
        }

        return $lesson;
    }

    /** 25 plain words: word1a … (letters only) so the built-in list is not needed. */
    private function manyWords(string $prefix): array
    {
        return collect(range(0, 24))->mapWithKeys(fn ($i) => [$prefix.chr(97 + $i).'word' => "km {$i}"])->all();
    }

    private function words(string $query = ''): array
    {
        Passport::actingAs($this->student);

        return $this->getJson(self::URL.$query)->assertOk()->json('data.words');
    }

    public function test_the_game_needs_login(): void
    {
        $this->getJson(self::URL)->assertUnauthorized();
    }

    public function test_words_come_only_from_published_lessons_of_the_level(): void
    {
        $this->lessonWith($this->a1, $this->manyWords('aa'));
        $this->lessonWith($this->a1, ['secret' => 'x'], draft: true);
        $this->lessonWith($this->a1, ['hidden' => 'x'], draftCourse: true);
        $this->lessonWith($this->a2, ['elephant' => 'ដំរី']);

        $words = collect($this->words('?level=A1'))->pluck('word');

        $this->assertCount(25, $words);
        $this->assertTrue($words->every(fn ($w) => str_starts_with($w, 'aa')));
        $this->assertNotContains('secret', $words);
        $this->assertNotContains('hidden', $words);
        $this->assertNotContains('elephant', $words);
    }

    public function test_only_plain_words_each_once_with_the_khmer_meaning(): void
    {
        $this->lessonWith($this->a1, [...$this->manyWords('bb'), 'rice field' => 'វាលស្រែ', "don't" => 'x', 'A' => 'x', 'supercalifragilistic' => 'x']);
        $this->lessonWith($this->a1, ['Bbaword' => 'again']);

        $words = collect($this->words('?level=A1'));

        $this->assertCount(25, $words, 'no spaces, no apostrophes, no 1-letter or 13+ letter words, no repeats');
        $this->assertTrue($words->pluck('word')->every(fn ($w) => preg_match('/^[a-z]{2,12}$/', $w) === 1));
        $this->assertSame('km 0', $words->firstWhere('word', 'bbaword')['meaning_km']);
    }

    public function test_the_built_in_list_fills_a_level_with_few_words(): void
    {
        $this->lessonWith($this->a2, ['elephant' => 'ដំរី', 'family' => 'គ្រួសារ']);

        $words = collect($this->words('?level=A2'))->pluck('word');

        $this->assertCount(config('learning.typing_fight.words_per_game'), $words);
        $this->assertContains('elephant', $words);
        $this->assertSame($words->count(), $words->unique()->count(), 'the built-in list does not repeat a lesson word');
    }

    public function test_no_level_uses_the_students_own_level(): void
    {
        $this->student->update(['level_id' => $this->a2->id]);
        $this->lessonWith($this->a2, ['elephant' => 'ដំរី']);
        Passport::actingAs($this->student);

        $this->getJson(self::URL)
            ->assertOk()
            ->assertJsonPath('data.level', 'A2')
            ->assertJsonPath('data.levels.0.code', 'A1')
            ->assertJsonPath('data.levels.1.code', 'A2');
    }

    public function test_an_unknown_level_is_refused(): void
    {
        Passport::actingAs($this->student);

        $this->getJson(self::URL.'?level=Z9')->assertUnprocessable()->assertJsonValidationErrors('level');
    }

    public function test_settings_come_from_admin_settings(): void
    {
        Setting::where('key', 'typing_fight_round_seconds')->update(['value' => '60']);
        Setting::where('key', 'typing_fight_cpu_hard_wpm')->update(['value' => '55']);
        Passport::actingAs($this->student);

        $this->getJson(self::URL)
            ->assertOk()
            ->assertJsonPath('data.round_seconds', 60)
            ->assertJsonPath('data.cpu_wpm', ['easy' => 20, 'normal' => 30, 'hard' => 55]);
    }

    public function test_a_round_time_outside_the_range_is_kept_inside_it(): void
    {
        Setting::where('key', 'typing_fight_round_seconds')->update(['value' => '5']);
        Passport::actingAs($this->student);

        $this->getJson(self::URL)->assertOk()->assertJsonPath('data.round_seconds', config('learning.typing_fight.round_seconds_min'));
    }

    public function test_the_game_can_be_turned_off_in_admin_settings(): void
    {
        Passport::actingAs($this->student);
        $this->getJson('/api/web/student/dashboard')->assertOk()->assertJsonPath('data.typing_fight', true);

        Setting::where('key', 'typing_fight_enabled')->update(['value' => '0']);

        $this->getJson(self::URL)->assertNotFound();
        $this->getJson('/api/web/student/dashboard')->assertOk()->assertJsonPath('data.typing_fight', false);
    }
}
