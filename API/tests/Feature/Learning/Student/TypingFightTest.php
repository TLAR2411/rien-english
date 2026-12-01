<?php

namespace Tests\Feature\Learning\Student;

use App\Models\Core\Setting;
use App\Models\Learning\GameTopic;
use App\Models\Learning\Lesson;
use App\Models\Learning\LessonWord;
use App\Models\Learning\TypingFightGame;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Passport\Passport;
use Tests\TestCase;

/**
 * T79 — Typing Fight: the game settings.
 * T80 — the server decides the computer's moves, replays the keys typed and saves the result;
 *       a finished game counts for the streak.
 * T85 — words by topic (Admin → Game topics) or Mixed, in a new random order every round.
 */
class TypingFightTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/web/student/games/typing-fight';

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        $this->student = $this->userWithRole('student');
    }

    private function topic(string $name): GameTopic
    {
        return GameTopic::where('name_en', $name)->firstOrFail();
    }

    /** Only these topics stay on (the 10 starter topics are made by the migration). */
    private function onlyTopics(string ...$names): void
    {
        GameTopic::whereNotIn('name_en', $names)->update(['is_active' => false]);
    }

    /** A lesson with these words (published unless $draft). */
    private function lessonWith(array $words, bool $draft = false): Lesson
    {
        $lesson = Lesson::factory()->create($draft ? ['status' => 'draft'] : []);
        foreach ($words as $word => $km) {
            LessonWord::factory()->for($lesson)->create(['word' => $word, 'meaning_km' => $km, 'meaning_en' => null]);
        }

        return $lesson;
    }

    private function start(array $body = ['speed' => 'normal']): TestResponse
    {
        Passport::actingAs($this->student);

        return $this->postJson(self::URL, $body);
    }

    /** The words of a new game (topic id, or null = Mixed). */
    private function words(?int $topic = null): array
    {
        return $this->start(['topic' => $topic, 'speed' => 'normal'])->assertCreated()->json('data.words');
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

    // ── Login, topics, words, settings (T79, T85) ──

    public function test_the_game_needs_login(): void
    {
        $this->getJson(self::URL)->assertUnauthorized();
        $this->postJson(self::URL, ['speed' => 'normal'])->assertUnauthorized();
        $this->postJson(self::URL.'/1/finish', ['keys' => []])->assertUnauthorized();
    }

    public function test_the_choose_screen_lists_the_topics_that_are_on(): void
    {
        $this->topic('Colors')->update(['is_active' => false]);
        $tiny = GameTopic::create(['name_en' => 'Tiny', 'icon' => 'tabler-category']);
        $tiny->replaceWords([['word' => 'one', 'meaning_km' => 'មួយ'], ['word' => 'two', 'meaning_km' => 'ពីរ']]);
        Passport::actingAs($this->student);

        $topics = collect($this->getJson(self::URL)->assertOk()->assertJsonMissingPath('data.levels')->json('data.topics'));

        $this->assertSame(['Animals', 'Fruits', 'Food and drinks', 'Family', 'School', 'Body', 'Jobs', 'Places', 'Weather'], $topics->pluck('name_en')->all());
        $this->assertSame(['id', 'name_en', 'name_km', 'icon', 'words_count', 'paragraphs_count', 'questions_count'], array_keys($topics->first()));
        $this->assertSame('សត្វ', $topics->first()['name_km']);
        $this->assertSame('tabler-paw', $topics->first()['icon']);
        $this->assertSame(20, $topics->first()['words_count']);
    }

    public function test_a_topic_gives_only_its_own_words_with_the_khmer_meaning(): void
    {
        $fruits = $this->topic('Fruits');

        $words = collect($this->words($fruits->id));

        $this->assertEqualsCanonicalizing($fruits->words()->pluck('word')->all(), $words->pluck('word')->all());
        $this->assertSame('ផ្លែប៉ោម', $words->firstWhere('word', 'apple')['meaning_km']);
        $this->assertSame($fruits->id, TypingFightGame::latest('id')->first()->game_topic_id);
    }

    public function test_mixed_uses_every_topic_that_is_on_and_published_lesson_words(): void
    {
        $this->onlyTopics('Colors');
        $this->lessonWith(['zebra' => 'សេះបង្កង់', 'rice field' => 'វាលស្រែ']);
        $this->lessonWith(['secret' => 'x'], draft: true);

        $words = collect($this->words())->pluck('word');

        $this->assertContains('zebra', $words);
        $this->assertContains('purple', $words);
        $this->assertNotContains('secret', $words, 'not from a draft lesson');
        $this->assertNotContains('rice field', $words, 'plain words only');
        $this->assertNotContains('buffalo', $words, 'not from a topic that is off');
        $this->assertSame($words->count(), $words->unique()->count());
        $this->assertNull(TypingFightGame::latest('id')->first()->game_topic_id);
    }

    public function test_mixed_with_few_words_is_filled_from_the_built_in_list(): void
    {
        GameTopic::query()->update(['is_active' => false]);
        $this->lessonWith(['zebra' => 'សេះបង្កង់']);

        $words = collect($this->words())->pluck('word');

        $this->assertCount(config('learning.typing_fight.words_per_game'), $words);
        $this->assertContains('zebra', $words);
        $this->assertSame($words->count(), $words->unique()->count());
    }

    public function test_every_round_has_a_new_order_and_never_starts_with_the_last_first_word(): void
    {
        $animals = $this->topic('Animals')->id;
        $rounds = collect(range(1, 6))->map(fn () => collect($this->words($animals))->pluck('word')->all());

        $this->assertGreaterThan(1, $rounds->map(fn ($r) => implode(',', $r))->unique()->count(), 'the order changes');
        for ($i = 1; $i < $rounds->count(); $i++) {
            $this->assertNotSame($rounds[$i - 1][0], $rounds[$i][0], 'two rounds in a row start differently');
        }
    }

    public function test_a_topic_that_is_off_or_unknown_or_a_bad_speed_is_refused(): void
    {
        $colors = $this->topic('Colors');
        $colors->update(['is_active' => false]);

        $this->start(['topic' => $colors->id, 'speed' => 'normal'])->assertUnprocessable()->assertJsonValidationErrors('topic');
        $this->start(['topic' => 99999, 'speed' => 'normal'])->assertUnprocessable()->assertJsonValidationErrors('topic');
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
        // 4 × (3 clean words = a super punch, then wait while its ultimate pauses the fight)
        $keys = [];
        foreach (range(0, 3) as $round) {
            $keys = [...$keys, ...$this->typed(['cat', 'cat', 'cat'], 1000 + $round * 4000)];
        }
        $this->travel(20)->seconds(); // the keys are not later than the time that really passed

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
