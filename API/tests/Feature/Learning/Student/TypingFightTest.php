<?php

namespace Tests\Feature\Learning\Student;

use App\Models\Core\Setting;
use App\Models\Learning\Course;
use App\Models\Learning\Lesson;
use App\Models\Learning\LessonWord;
use App\Models\Learning\Level;
use App\Models\Learning\TypingFightGame;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Passport\Passport;
use Tests\TestCase;

/**
 * T79 — Typing Fight: words from published lessons of a level, and the game settings.
 * T80 — the server decides the computer's moves, replays the keys typed and saves the result;
 *       a finished game counts for the streak.
 */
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

    /** 25 plain words: aaaword, aabword … (letters only) so the built-in list is not needed. */
    private function manyWords(string $prefix): array
    {
        return collect(range(0, 24))->mapWithKeys(fn ($i) => [$prefix.chr(97 + $i).'word' => "km {$i}"])->all();
    }

    private function start(array $body = ['speed' => 'normal']): TestResponse
    {
        Passport::actingAs($this->student);

        return $this->postJson(self::URL, $body);
    }

    private function words(string $level): array
    {
        return $this->start(['level' => $level, 'speed' => 'normal'])->assertCreated()->json('data.words');
    }

    /**
     * A started game with known words and computer moves (so the result is known).
     *
     * @param  array<int, string>  $words
     * @param  array<int, array{0: int, 1: int}>  $cpuMoves
     */
    private function game(array $words = ['cat'], array $cpuWords = ['dog'], array $cpuMoves = []): TypingFightGame
    {
        $id = $this->start()->assertCreated()->json('data.id');
        $game = TypingFightGame::findOrFail($id);
        $game->update([
            'words' => array_map(fn ($w) => ['word' => $w, 'meaning_km' => "km {$w}", 'meaning_en' => null], $words),
            'cpu_words' => $cpuWords,
            'cpu_events' => $cpuMoves,
            'round_seconds' => 90,
            'started_at' => now()->subMinutes(2), // the round really took this long
        ]);

        return $game;
    }

    /** Keys for typing these words right, one key every $gap ms, from $at. */
    private function typed(array $words, int $at = 1000, int $gap = 100): array
    {
        $keys = [];
        foreach ($words as $word) {
            foreach (str_split($word) as $letter) {
                $keys[] = [$at, $letter];
                $at += $gap;
            }
        }

        return $keys;
    }

    private function finish(TypingFightGame $game, array $keys): TestResponse
    {
        return $this->postJson(self::URL."/{$game->id}/finish", ['keys' => $keys]);
    }

    // ── Login, words, settings (T79) ──

    public function test_the_game_needs_login(): void
    {
        $this->getJson(self::URL)->assertUnauthorized();
        $this->postJson(self::URL, ['speed' => 'normal'])->assertUnauthorized();
        $this->postJson(self::URL.'/1/finish', ['keys' => []])->assertUnauthorized();
    }

    public function test_words_come_only_from_published_lessons_of_the_level(): void
    {
        $this->lessonWith($this->a1, $this->manyWords('aa'));
        $this->lessonWith($this->a1, ['secret' => 'x'], draft: true);
        $this->lessonWith($this->a1, ['hidden' => 'x'], draftCourse: true);
        $this->lessonWith($this->a2, ['elephant' => 'ដំរី']);

        $words = collect($this->words('A1'))->pluck('word');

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

        $words = collect($this->words('A1'));

        $this->assertCount(25, $words, 'no spaces, no apostrophes, no 1-letter or 13+ letter words, no repeats');
        $this->assertTrue($words->pluck('word')->every(fn ($w) => preg_match('/^[a-z]{2,12}$/', $w) === 1));
        $this->assertSame('km 0', $words->firstWhere('word', 'bbaword')['meaning_km']);
    }

    public function test_the_built_in_list_fills_a_level_with_few_words(): void
    {
        $this->lessonWith($this->a2, ['elephant' => 'ដំរី', 'family' => 'គ្រួសារ']);

        $words = collect($this->words('A2'))->pluck('word');

        $this->assertCount(config('learning.typing_fight.words_per_game'), $words);
        $this->assertContains('elephant', $words);
        $this->assertSame($words->count(), $words->unique()->count(), 'the built-in list does not repeat a lesson word');
    }

    public function test_no_level_uses_the_students_own_level(): void
    {
        $this->student->update(['level_id' => $this->a2->id]);
        Passport::actingAs($this->student);

        $this->getJson(self::URL)
            ->assertOk()
            ->assertJsonPath('data.level', 'A2')
            ->assertJsonPath('data.levels.0.code', 'A1')
            ->assertJsonPath('data.levels.1.code', 'A2')
            ->assertJsonMissingPath('data.words');
        $this->start()->assertCreated()->assertJsonPath('data.level', 'A2');
    }

    public function test_an_unknown_level_or_speed_is_refused(): void
    {
        Passport::actingAs($this->student);

        $this->getJson(self::URL.'?level=Z9')->assertUnprocessable()->assertJsonValidationErrors('level');
        $this->start(['level' => 'Z9', 'speed' => 'normal'])->assertUnprocessable()->assertJsonValidationErrors('level');
        $this->start(['speed' => 'turbo'])->assertUnprocessable()->assertJsonValidationErrors('speed');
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
        $this->start()->assertJsonPath('data.round_seconds', 60);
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
        $this->getJson('/api/web/student/dashboard')->assertOk()->assertJsonPath('data.typing_fight.wins', 0);

        Setting::where('key', 'typing_fight_enabled')->update(['value' => '0']);

        $this->getJson(self::URL)->assertNotFound();
        $this->start()->assertNotFound();
        $this->getJson('/api/web/student/dashboard')->assertOk()->assertJsonPath('data.typing_fight', null);
    }

    // ── The server decides the computer's moves (T80) ──

    public function test_starting_saves_the_words_and_the_computers_moves(): void
    {
        Setting::where('key', 'typing_fight_round_seconds')->update(['value' => '60']);

        $data = $this->start(['speed' => 'hard'])->assertCreated()->json('data');

        $game = TypingFightGame::findOrFail($data['id']);
        $this->assertSame($this->student->id, $game->user_id);
        $this->assertSame('hard', $game->speed);
        $this->assertNull($game->finished_at);
        $this->assertSame($game->cpu_events, $data['cpu']['moves']);
        $this->assertSame(collect($data['words'])->pluck('word')->sort()->values()->all(), collect($data['cpu']['words'])->sort()->values()->all());

        $times = array_column($data['cpu']['moves'], 0);
        $this->assertNotEmpty($times);
        $this->assertSame($times, collect($times)->sort()->values()->all(), 'moves are in time order');
        $this->assertLessThan(60000, max($times), 'moves stay inside the round');
        // Hard = 45 words a minute ≈ 267 ms a letter: about 225 letters in 60 s
        $this->assertGreaterThan(150, count($times));
    }

    // ── Laravel works out the result from the keys (T80) ──

    public function test_typing_well_wins_by_knock_out_and_the_server_works_out_the_score(): void
    {
        $game = $this->game(['cat']);
        $keys = $this->typed(array_fill(0, 12, 'cat'));

        // Extra numbers from the browser are ignored: the server works them out
        $this->postJson(self::URL."/{$game->id}/finish", ['keys' => $keys, 'wpm' => 999, 'result' => 'win'])
            ->assertOk()
            ->assertJsonPath('data.result', 'win')
            ->assertJsonPath('data.knock_out', true)
            ->assertJsonPath('data.mistakes', 0)
            ->assertJsonPath('data.accuracy', 100)
            ->assertJsonPath('data.missed', []);

        $game->refresh();
        $this->assertNotNull($game->finished_at);
        $this->assertSame('win', $game->result);
        $this->assertSame(0, $game->opponent_hp_left);
        $this->assertSame(100, $game->hp_left);
        // 7, 7, 14 (super punch) = 28 every 3 words: 98 after 11 words, knocked out by the 12th (a super punch)
        $this->assertSame(12, $game->words_typed);
        $this->assertLessThan(999, $game->wpm);
    }

    public function test_three_clean_words_give_a_super_punch(): void
    {
        $game = $this->game(['cat']);

        $this->finish($game, $this->typed(['cat', 'cat', 'cat']))->assertOk();

        // 7 + 7 + 14 = 28 damage
        $this->assertSame(72, $game->refresh()->opponent_hp_left);
        $this->assertSame('win', $game->result);
        $this->assertFalse($game->knock_out, 'time ran out: more health wins');
        $this->assertSame(90, $game->seconds);
    }

    public function test_a_wrong_letter_hits_the_student_and_the_word_is_listed_to_learn(): void
    {
        $game = $this->game(['cat']);

        $this->finish($game, [[1000, 'c'], [1100, 'x'], [1200, 'a'], [1300, 't']])
            ->assertOk()
            ->assertJsonPath('data.mistakes', 1)
            ->assertJsonPath('data.accuracy', 75)
            ->assertJsonPath('data.missed.0.word', 'cat')
            ->assertJsonPath('data.missed.0.meaning_km', 'km cat');

        $this->assertSame(97, $game->refresh()->hp_left);
        $this->assertSame(93, $game->opponent_hp_left);
    }

    public function test_the_computers_moves_hit_the_student(): void
    {
        // The computer types "dog" (3 letters) again and again: 7 damage each word
        $moves = [];
        for ($i = 0; $i < 45; $i++) {
            $moves[] = [1000 + $i * 300, 1];
        }
        $game = $this->game(['cat'], ['dog'], $moves);

        $this->finish($game, [])->assertOk()->assertJsonPath('data.result', 'lose')->assertJsonPath('data.knock_out', true);

        $this->assertSame(0, $game->refresh()->hp_left);
        $this->assertSame(0, $game->words_typed);
        $this->assertSame(0, $game->accuracy);
    }

    public function test_a_game_is_finished_only_once_and_only_by_its_student(): void
    {
        $game = $this->game();
        $this->finish($game, $this->typed(['cat']))->assertOk();
        $this->finish($game, $this->typed(['cat']))->assertStatus(409);

        $other = $this->game();
        Passport::actingAs($this->userWithRole('student'));
        $this->finish($other, $this->typed(['cat']))->assertNotFound();
        $this->assertNull($other->refresh()->finished_at);
    }

    public function test_words_typed_too_fast_are_refused(): void
    {
        $game = $this->game(['elephant']);

        $this->finish($game, $this->typed(['elephant'], gap: 5))->assertUnprocessable()->assertJsonValidationErrors('keys');

        $this->assertNull($game->refresh()->finished_at);
    }

    public function test_keys_later_than_the_real_time_are_refused(): void
    {
        $game = $this->game();
        $game->update(['started_at' => now()->subSeconds(10)]);

        $this->finish($game, [[60000, 'c']])->assertUnprocessable()->assertJsonValidationErrors('keys');
    }

    public function test_keys_must_be_in_order_inside_the_round_and_letters_only(): void
    {
        $game = $this->game();

        $this->finish($game, [[2000, 'c'], [1000, 'a']])->assertUnprocessable()->assertJsonValidationErrors('keys');
        $this->finish($game, [[95000, 'c']])->assertUnprocessable()->assertJsonValidationErrors('keys.0.0');
        $this->finish($game, [[1000, 'C']])->assertUnprocessable()->assertJsonValidationErrors('keys.0.1');
        $this->finish($game, [[1000]])->assertUnprocessable()->assertJsonValidationErrors('keys.0');
    }

    // ── Streak and best scores (T80) ──

    public function test_a_finished_game_counts_for_the_streak_and_a_started_one_does_not(): void
    {
        $game = $this->game();
        $this->getJson('/api/web/student/dashboard')->assertJsonPath('data.streak.current', 0);

        $this->finish($game, $this->typed(['cat']))->assertOk();

        $this->getJson('/api/web/student/dashboard')
            ->assertJsonPath('data.streak.current', 1)
            ->assertJsonPath('data.streak.today_done', true);
    }

    public function test_my_best_speed_and_wins_are_shown(): void
    {
        $this->finish($this->game(), $this->typed(array_fill(0, 12, 'cat'), gap: 100))->assertOk()
            ->assertJsonPath('data.best.wins', 1)
            ->assertJsonPath('data.new_best_wpm', true);
        $best = TypingFightGame::query()->finished()->max('wpm');

        $this->finish($this->game(), $this->typed(['cat'], gap: 300))->assertOk()
            ->assertJsonPath('data.new_best_wpm', false);

        $this->getJson(self::URL)->assertOk()
            ->assertJsonPath('data.best.best_wpm', $best)
            ->assertJsonPath('data.best.wins', 2)
            ->assertJsonPath('data.best.games', 2);
        $this->getJson('/api/web/student/dashboard')->assertJsonPath('data.typing_fight.best_wpm', $best);
    }
}
