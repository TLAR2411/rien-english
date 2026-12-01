<?php

namespace Tests\Feature\Learning\Student;

use App\Models\Core\Setting;
use App\Models\Learning\GameTopic;
use App\Models\Learning\GameTopicParagraph;
use App\Models\Learning\TypingFightGame;
use App\Models\User;
use App\Services\Learning\TypingFightParagraphReplay;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Passport\Passport;
use Tests\TestCase;

/**
 * T86 — Typing Fight "Paragraph" mode: type a short text of the topic against the computer,
 * exactly as it is shown: capital letters and punctuation . , ! ? ' " : ; - too.
 * A right word punches (its share of 100 HP, the whole paragraph = K.O.), a wrong key is a hit from
 * the computer (Easy 2 / Normal 4 / Hard 6). Time up before the end = the computer wins.
 * Laravel replays the keys (TypingFightParagraphReplay); visitors can play too (nothing saved).
 */
class TypingFightParagraphTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/web/student/games/typing-fight';

    private const GUEST_URL = '/api/web/site/games/typing-fight';

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        $this->student = $this->userWithRole('student');
        Passport::actingAs($this->student);
    }

    private function topic(string $name): GameTopic
    {
        return GameTopic::where('name_en', $name)->firstOrFail();
    }

    private function start(array $body = []): TestResponse
    {
        return $this->postJson(self::URL, ['kind' => 'paragraph', 'speed' => 'normal', ...$body]);
    }

    /** A started paragraph game with a known paragraph (the round really took 2 minutes). */
    private function game(string $paragraph, string $speed = 'normal', int $seconds = 90): TypingFightGame
    {
        $game = TypingFightGame::findOrFail($this->start(['speed' => $speed])->assertCreated()->json('data.id'));
        $game->update(['paragraph' => $paragraph, 'round_seconds' => $seconds, 'started_at' => now()->subMinutes(2)]);

        return $game;
    }

    /** Keys for typing this text exactly (a space is sent as "_"), one key every $gap ms. */
    private function typed(string $text, int $at = 1000, int $gap = 100): array
    {
        return array_map(function (string $key, int $i) use ($at, $gap) {
            return [$at + $i * $gap, $key === ' ' ? '_' : $key];
        }, str_split($text), array_keys(str_split($text)));
    }

    private function finish(TypingFightGame $game, array $keys): TestResponse
    {
        return $this->postJson(self::URL."/{$game->id}/finish", ['keys' => $keys]);
    }

    public function test_the_starter_topics_have_paragraphs_students_can_type(): void
    {
        $paragraphs = GameTopicParagraph::with('topic')->get();

        $this->assertSame(10, $paragraphs->pluck('game_topic_id')->unique()->count());
        foreach ($paragraphs as $paragraph) {
            $this->assertMatchesRegularExpression(config('learning.typing_fight.paragraph_pattern'), $paragraph->text);
            $length = strlen(TypingFightParagraphReplay::typedText($paragraph->text));
            $this->assertGreaterThanOrEqual(40, $length, $paragraph->text);
            $this->assertLessThanOrEqual(400, $length, $paragraph->text);
        }
    }

    public function test_the_typed_text_keeps_capitals_and_punctuation_with_one_space_between_words(): void
    {
        $this->assertSame('Hi, it\'s me! "OK" - yes?', TypingFightParagraphReplay::typedText("Hi,  it’s me!\n“OK” - yes?"));
        $this->assertSame('I have cats.', TypingFightParagraphReplay::typedText('I have 10 cats.'), 'keys the game keyboard does not have are left out');
    }

    public function test_the_choose_screen_has_the_hits_and_the_paragraphs_of_each_topic(): void
    {
        $data = $this->getJson(self::URL)->assertOk()->json('data');

        $this->assertSame(['easy' => 2, 'normal' => 4, 'hard' => 6], $data['paragraph_hit']);
        $this->assertSame(2, $data['topics'][0]['paragraphs_count']);
    }

    public function test_a_paragraph_game_gives_one_paragraph_of_the_topic_and_no_computer_moves(): void
    {
        $animals = $this->topic('Animals');

        $data = $this->start(['topic' => $animals->id, 'speed' => 'hard'])->assertCreated()->json('data');

        $this->assertSame('paragraph', $data['kind']);
        $this->assertContains($data['paragraph'], $animals->paragraphs()->pluck('text')->all());
        $this->assertSame(6, $data['hit']);
        $this->assertSame([], $data['words']);
        $this->assertSame([], $data['cpu']['moves']);
        // Enough time to type it at 15 words a minute (75 letters), + 5 seconds to start reading
        $letters = strlen(TypingFightParagraphReplay::typedText($data['paragraph']));
        $this->assertSame((int) ceil($letters / 75 * 60) + 5, $data['round_seconds']);

        $game = TypingFightGame::findOrFail($data['id']);
        $this->assertSame('paragraph', $game->kind);
        $this->assertSame($data['paragraph'], $game->paragraph);
    }

    public function test_the_paragraph_time_follows_admin_settings(): void
    {
        Setting::where('key', 'typing_fight_paragraph_wpm')->update(['value' => '30']);

        $data = $this->start()->assertCreated()->json('data');

        $letters = strlen(TypingFightParagraphReplay::typedText($data['paragraph']));
        $this->assertSame(max(30, (int) ceil($letters / 150 * 60) + 5), $data['round_seconds']);
    }

    public function test_two_games_in_a_row_do_not_play_the_same_paragraph(): void
    {
        $topic = $this->topic('Weather')->id;

        $first = $this->start(['topic' => $topic])->json('data.paragraph');
        $second = $this->start(['topic' => $topic])->json('data.paragraph');

        $this->assertNotSame($first, $second);
    }

    public function test_a_topic_without_paragraphs_is_refused_and_mixed_falls_back_to_built_in_ones(): void
    {
        $colors = $this->topic('Colors');
        $colors->replaceParagraphs([]);

        $this->start(['topic' => $colors->id])->assertUnprocessable()->assertJsonValidationErrors('topic');

        GameTopicParagraph::query()->delete();
        $paragraph = $this->start()->assertCreated()->json('data.paragraph');
        $this->assertContains($paragraph, config('learning.typing_fight.fallback_paragraphs'));
    }

    public function test_typing_the_whole_paragraph_knocks_the_computer_out(): void
    {
        $game = $this->game('The cat sat. A dog ran!');

        $data = $this->finish($game, $this->typed('The cat sat. A dog ran!'))->assertOk()->json('data');

        $this->assertSame('paragraph', $data['kind']);
        $this->assertSame('win', $data['result']);
        $this->assertTrue($data['knock_out']);
        $this->assertSame(6, $data['words']);
        $this->assertSame(0, $data['mistakes']);
        $this->assertSame(100, $data['accuracy']);
        $game->refresh();
        $this->assertSame(100, $game->hp_left);
        $this->assertSame(0, $game->opponent_hp_left);
        $this->assertSame(23, $game->letters_right, 'the spaces and punctuation count as keys typed');
    }

    public function test_a_small_letter_for_a_capital_and_a_missing_punctuation_key_are_wrong(): void
    {
        $game = $this->game('Hi, Tom.');
        // "h" for "H", then a space where the comma is
        $keys = [[1000, 'h'], [1100, 'H'], [1200, 'i'], [1300, '_'], [1400, ','], [1500, '_'], [1600, 'T'], [1700, 'o'], [1800, 'm'], [1900, '.']];

        $data = $this->finish($game, $keys)->assertOk()->json('data');

        $this->assertSame(2, $data['mistakes']);
        $this->assertSame('win', $data['result']);
        $this->assertSame(2, $data['words'], '"Tom." is finished by its full stop');
        $this->assertSame(['hi'], array_column($data['missed'], 'word'));
        $this->assertSame(100 - 2 * 4, $game->refresh()->hp_left);
    }

    public function test_a_word_is_finished_only_with_its_punctuation(): void
    {
        $game = $this->game('Yes, no.');

        $this->finish($game, $this->typed('Yes'))->assertOk();

        $this->assertSame(0, $game->refresh()->words_typed);
        $this->assertSame(100, $game->opponent_hp_left);
    }

    public function test_a_wrong_key_is_a_hit_from_the_computer_by_its_strength(): void
    {
        $game = $this->game('My dog is big and he can run.', 'hard');
        // "dog" typed "dig" first (i is wrong, then o), and a letter instead of the space after "is"
        $keys = [[1000, 'M'], [1100, 'y'], [1200, '_'], [1300, 'd'], [1400, 'i'], [1500, 'o'], [1600, 'g'], [1700, '_'], [1800, 'i'], [1900, 's'], [2000, 'x']];

        $data = $this->finish($game, $keys)->assertOk()->json('data');

        $this->assertSame(2, $data['mistakes']);
        $this->assertSame('lose', $data['result'], 'time up before the end of the paragraph');
        $this->assertFalse($data['knock_out']);
        $this->assertSame(100 - 2 * 6, $game->refresh()->hp_left);
        // "dog" is a word of the Animals topic: it comes with its Khmer meaning
        $this->assertSame(['dog', 'is'], array_column($data['missed'], 'word'));
        $this->assertSame('ឆ្កែ', $data['missed'][0]['meaning_km']);
        $this->assertNull($data['missed'][1]['meaning_km']);
    }

    public function test_the_computer_wins_by_knock_out_after_too_many_wrong_keys(): void
    {
        $game = $this->game('Hello my friend, how are you today?', 'hard');
        $keys = array_map(fn (int $i) => [1000 + $i * 100, 'z'], range(0, 16)); // 17 × 6 HP

        $data = $this->finish($game, $keys)->assertOk()->json('data');

        $this->assertSame('lose', $data['result']);
        $this->assertTrue($data['knock_out']);
        $this->assertSame(0, $game->refresh()->hp_left);
        $this->assertSame(100, $game->opponent_hp_left);
    }

    public function test_each_word_takes_its_share_of_the_computers_health(): void
    {
        $game = $this->game('aa bbbbbb', 'normal');

        $this->finish($game, $this->typed('aa bbb'))->assertOk();

        // 5 of the 8 letters typed (only the first word is finished): the computer lost 25 HP
        $this->assertSame(75, $game->refresh()->opponent_hp_left);
        $this->assertSame(1, $game->words_typed);
    }

    public function test_keys_typed_after_the_time_do_not_count(): void
    {
        $game = $this->game('one two three four', seconds: 30);
        // "one t": the last key comes at 30 000 ms, the end of the round
        $keys = $this->typed('one two three four', at: 29600, gap: 100);

        $this->finish($game, array_slice($keys, 0, 5))->assertOk();

        $this->assertSame('lose', $game->refresh()->result);
        $this->assertSame(1, $game->words_typed);
    }

    public function test_a_space_key_is_only_for_paragraph_games(): void
    {
        $words = TypingFightGame::findOrFail($this->postJson(self::URL, ['speed' => 'normal'])->json('data.id'));
        $words->update(['started_at' => now()->subMinutes(2)]);

        $this->finish($words, [[1000, '_']])->assertUnprocessable()->assertJsonValidationErrors('keys.0.1');

        $paragraph = $this->game('Hi you, how are you?');
        $this->finish($paragraph, [[1000, '5']])->assertUnprocessable()->assertJsonValidationErrors('keys.0.1');
        $this->finish($paragraph, [[1000, 'H'], [1100, 'i'], [1200, ','], [1300, '_'], [1400, '?']])->assertOk();
    }

    public function test_paragraphs_typed_impossibly_fast_are_not_saved(): void
    {
        $game = $this->game('Elephants are big animals.');

        $this->finish($game, $this->typed('Elephants are big animals.', gap: 5))->assertUnprocessable()->assertJsonValidationErrors('keys');

        $this->assertNull($game->refresh()->finished_at);
    }

    public function test_a_wrong_kind_is_refused(): void
    {
        $this->start(['kind' => 'story'])->assertUnprocessable()->assertJsonValidationErrors('kind');
    }

    public function test_a_visitor_can_play_a_paragraph_and_nothing_is_saved(): void
    {
        $this->app['auth']->forgetGuards();
        $fruits = $this->topic('Fruits');

        $data = $this->withHeaders(['Authorization' => ''])
            ->postJson(self::GUEST_URL, ['kind' => 'paragraph', 'topic' => $fruits->id, 'speed' => 'easy'])
            ->assertOk()
            ->json('data');

        $this->assertSame('paragraph', $data['kind']);
        $this->assertContains($data['paragraph'], $fruits->paragraphs()->pluck('text')->all());
        $this->assertSame(2, $data['hit']);
        $this->assertArrayNotHasKey('id', $data);
        $this->assertSame(0, TypingFightGame::count());
    }
}
