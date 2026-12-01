<?php

namespace Tests\Feature\Learning\Student;

use App\Models\Core\Setting;
use App\Models\Learning\GameTopic;
use App\Models\Learning\GameTopicQuestion;
use App\Models\Learning\TypingFightGame;
use App\Models\User;
use App\Services\Learning\TypingFightQuestions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Passport\Passport;
use Tests\TestCase;

/**
 * T87 — Typing Fight "Question" mode: a question of the topic with 3 answers, one is right.
 * Laravel checks every answer (the right answer is never sent before): right → the computer loses
 * 20 HP (5 right = K.O.); wrong or time up → the student loses Easy 15 / Normal 20 / Hard 25 HP.
 * After the last question more HP wins. Visitors play with sealed right answers, nothing saved.
 */
class TypingFightQuestionTest extends TestCase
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
        return $this->postJson(self::URL, ['kind' => 'question', 'speed' => 'normal', ...$body]);
    }

    private function game(string $speed = 'normal'): TypingFightGame
    {
        return TypingFightGame::findOrFail($this->start(['speed' => $speed])->assertCreated()->json('data.id'));
    }

    private function answer(TypingFightGame $game, int $index, ?string $answer): TestResponse
    {
        return $this->postJson(self::URL."/{$game->id}/answer", ['index' => $index, 'answer' => $answer]);
    }

    /** The right (or a wrong) answer of question `index`, as the student would type it. */
    private function pick(TypingFightGame $game, int $index, bool $right = true): string
    {
        $question = $game->refresh()->questions[$index];
        $wrong = array_values(array_diff(array_keys($question['answers']), [$question['right']]))[0];

        return $question['answers'][$right ? $question['right'] : $wrong];
    }

    public function test_the_starter_topics_have_questions_students_can_type(): void
    {
        $questions = GameTopicQuestion::all();

        $this->assertSame(10, $questions->pluck('game_topic_id')->unique()->count());
        $this->assertSame(50, $questions->count());
        foreach ($questions as $question) {
            $answers = array_map([TypingFightQuestions::class, 'normalize'], $question->answers());
            foreach ($answers as $a => $one) {
                $this->assertMatchesRegularExpression(config('learning.typing_fight.answer_pattern'), $one, $question->question);
                foreach ($answers as $b => $other) {
                    $this->assertFalse($a !== $b && str_starts_with($other, $one), "{$question->question}: {$one} / {$other}");
                }
            }
        }
    }

    public function test_the_choose_screen_has_the_question_settings_and_counts(): void
    {
        $data = $this->getJson(self::URL)->assertOk()->json('data');

        $this->assertSame(['easy' => 15, 'normal' => 20, 'hard' => 25], $data['question_hit']);
        $this->assertSame(15, $data['question_seconds']);
        $this->assertSame(5, $data['topics'][0]['questions_count']);
    }

    public function test_a_question_game_never_sends_the_right_answers(): void
    {
        $animals = $this->topic('Animals');

        $response = $this->start(['topic' => $animals->id, 'speed' => 'hard'])->assertCreated();
        $data = $response->json('data');

        $this->assertSame('question', $data['kind']);
        $this->assertSame(15, $data['round_seconds'], 'seconds for one question');
        $this->assertSame(25, $data['hit']);
        $this->assertSame(20, $data['damage']);
        $this->assertNull($data['token'], 'a student\'s right answers stay in the saved game');
        $this->assertCount(5, $data['questions'], 'all 5 questions of the topic');
        $this->assertSame(['question', 'answers'], array_keys($data['questions'][0]));
        $this->assertStringNotContainsString('"right"', $response->getContent());

        $game = TypingFightGame::findOrFail($data['id']);
        $this->assertSame('question', $game->kind);
        foreach ($game->questions as $i => $question) {
            $saved = $animals->questions()->where('question', $question['question'])->firstOrFail();
            $this->assertSame($saved->answer, $question['answers'][$question['right']]);
            $this->assertEqualsCanonicalizing($saved->answers(), $data['questions'][$i]['answers']);
        }
    }

    public function test_mixed_has_ten_questions_and_the_time_follows_admin_settings(): void
    {
        Setting::where('key', 'typing_fight_question_seconds')->update(['value' => '10']);

        $data = $this->start()->assertCreated()->json('data');

        $this->assertCount(10, $data['questions']);
        $this->assertSame(10, $data['round_seconds']);
    }

    public function test_a_topic_with_too_few_questions_is_refused_and_mixed_falls_back_to_built_in_ones(): void
    {
        $colors = $this->topic('Colors');
        $colors->replaceQuestions([['question' => 'What color is grass?', 'answers' => ['green', 'red', 'blue']]]);

        $this->start(['topic' => $colors->id])->assertUnprocessable()->assertJsonValidationErrors('topic');
        $this->assertSame(0, collect($this->getJson(self::URL)->json('data.topics'))->firstWhere('id', $colors->id)['questions_count']);

        GameTopicQuestion::query()->delete();
        $questions = collect($this->start()->assertCreated()->json('data.questions'))->pluck('question');
        $this->assertCount(10, $questions);
        $this->assertEmpty($questions->diff(collect(config('learning.typing_fight.fallback_questions'))->pluck(0)));
    }

    public function test_a_right_answer_hits_the_computer(): void
    {
        $game = $this->game();

        $data = $this->answer($game, 0, '  '.strtoupper($this->pick($game, 0)).' ')->assertOk()->json('data');

        $this->assertTrue($data['right'], 'capital letters and spaces around do not matter');
        $this->assertSame($this->pick($game, 0), $data['answer']);
        $this->assertSame(['you' => 100, 'cpu' => 80], $data['hp']);
        $this->assertNull($data['result']);
        $this->assertTrue($game->refresh()->answers[0]['right']);
    }

    public function test_a_wrong_answer_hits_the_student_and_shows_the_right_answer(): void
    {
        $game = $this->game('hard');

        $data = $this->answer($game, 0, $this->pick($game, 0, right: false))->assertOk()->json('data');

        $this->assertFalse($data['right']);
        $this->assertSame($this->pick($game, 0), $data['answer']);
        $this->assertSame(['you' => 75, 'cpu' => 100], $data['hp']);
    }

    public function test_time_up_and_a_text_that_is_not_one_of_the_answers_are_wrong(): void
    {
        $game = $this->game();

        $this->answer($game, 0, null)->assertOk()->assertJsonPath('data.right', false);
        $this->answer($game, 1, 'banana split')->assertOk()->assertJsonPath('data.right', false);

        $this->assertSame([null, null], array_column($game->refresh()->answers, 'choice'));
    }

    public function test_an_answer_sent_after_the_time_counts_as_time_up(): void
    {
        $game = $this->game();
        // 15 s for the question + 8 s for the pause and a slow internet
        $game->update(['started_at' => now()->subSeconds(24)]);

        $data = $this->answer($game, 0, $this->pick($game, 0))->assertOk()->json('data');

        $this->assertFalse($data['right']);
        $this->assertTrue($data['late']);
        $this->assertSame(80, $data['hp']['you']);
    }

    public function test_questions_are_answered_in_order_and_once(): void
    {
        $game = $this->game();

        $this->answer($game, 1, $this->pick($game, 1))->assertUnprocessable()->assertJsonValidationErrors('index');
        $this->answer($game, 0, $this->pick($game, 0))->assertOk();
        $this->answer($game, 0, $this->pick($game, 0))->assertUnprocessable()->assertJsonValidationErrors('index');
        $this->answer($game, 10, 'cat')->assertUnprocessable()->assertJsonValidationErrors('index');

        $this->assertCount(1, $game->refresh()->answers);
    }

    public function test_five_right_answers_knock_the_computer_out_and_the_game_is_saved(): void
    {
        $game = $this->game();

        foreach (range(0, 3) as $i) {
            $this->answer($game, $i, $this->pick($game, $i))->assertOk()->assertJsonPath('data.result', null);
        }
        $result = $this->answer($game, 4, $this->pick($game, 4))->assertOk()->json('data.result');

        $this->assertSame('question', $result['kind']);
        $this->assertSame('win', $result['result']);
        $this->assertTrue($result['knock_out']);
        $this->assertSame(5, $result['words']);
        $this->assertSame(0, $result['mistakes']);
        $this->assertSame(100, $result['accuracy']);
        $this->assertSame([], $result['missed']);
        $this->assertSame(1, $result['best']['wins']);
        $game->refresh();
        $this->assertNotNull($game->finished_at);
        $this->assertSame([100, 0], [$game->hp_left, $game->opponent_hp_left]);

        $this->answer($game, 5, $this->pick($game, 5))->assertStatus(409);
        $this->postJson(self::URL."/{$game->id}/finish", ['keys' => []])->assertStatus(409);
    }

    public function test_after_the_last_question_more_health_wins_and_missed_questions_show_their_answer(): void
    {
        $game = $this->game('easy');
        // Right, wrong, right, wrong … then wrong, wrong: 4 right (computer 20 HP), 6 wrong (student 10 HP)
        $plan = [true, false, true, false, true, false, true, false, false, false];
        foreach ($plan as $i => $right) {
            $response = $this->answer($game, $i, $this->pick($game, $i, $right))->assertOk();
        }
        $result = $response->json('data.result');

        $this->assertSame('lose', $result['result']);
        $this->assertFalse($result['knock_out']);
        $this->assertSame(10, $result['gap']);
        $this->assertSame(40, $result['accuracy']);
        $this->assertCount(6, $result['missed']);
        $first = $game->refresh()->questions[1];
        $this->assertSame([
            'question' => $first['question'],
            'answer' => $first['answers'][$first['right']],
            'chosen' => $this->pick($game, 1, right: false),
        ], $result['missed'][0]);
    }

    public function test_a_question_game_cannot_be_finished_before_it_is_over(): void
    {
        $game = $this->game();
        $this->answer($game, 0, $this->pick($game, 0))->assertOk();

        $this->postJson(self::URL."/{$game->id}/finish", ['keys' => []])->assertUnprocessable()->assertJsonValidationErrors('keys');
        $this->postJson(self::URL."/{$game->id}/finish", ['keys' => [[1000, 'a']]])->assertUnprocessable()->assertJsonValidationErrors('keys');
        $this->assertNull($game->refresh()->finished_at);
    }

    public function test_only_my_own_question_game_can_be_answered(): void
    {
        $game = $this->game();
        $words = TypingFightGame::findOrFail($this->postJson(self::URL, ['speed' => 'normal'])->json('data.id'));

        $this->answer($words, 0, 'cat')->assertNotFound();

        Passport::actingAs($this->userWithRole('student'));
        $this->answer($game, 0, 'cat')->assertNotFound();
    }

    public function test_a_visitor_plays_with_sealed_answers_and_nothing_is_saved(): void
    {
        $this->app['auth']->forgetGuards();
        $fruits = $this->topic('Fruits');

        $response = $this->withHeaders(['Authorization' => ''])
            ->postJson(self::GUEST_URL, ['kind' => 'question', 'topic' => $fruits->id, 'speed' => 'easy'])
            ->assertOk();
        $data = $response->json('data');

        $this->assertSame('question', $data['kind']);
        $this->assertSame(15, $data['hit']);
        $this->assertArrayNotHasKey('id', $data);
        $this->assertNotEmpty($data['token']);
        $this->assertStringNotContainsString('"right"', $response->getContent());

        $question = $data['questions'][0];
        $right = $fruits->questions()->where('question', $question['question'])->value('answer');
        $wrong = collect($question['answers'])->first(fn ($a) => $a !== $right);

        $check = fn (?string $answer, ?string $token = null) => $this->postJson(self::GUEST_URL.'/answer', ['token' => $token ?? $data['token'], 'index' => 0, 'answer' => $answer]);
        $check($right)->assertOk()->assertJsonPath('data.right', true)->assertJsonPath('data.answer', $right);
        $check($wrong)->assertOk()->assertJsonPath('data.right', false)->assertJsonPath('data.answer', $right);
        $check(null)->assertOk()->assertJsonPath('data.right', false);
        $check($right, 'not-a-real-token')->assertUnprocessable()->assertJsonValidationErrors('token');

        $this->assertSame(0, TypingFightGame::count());
    }
}
