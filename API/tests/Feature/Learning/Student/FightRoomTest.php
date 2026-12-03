<?php

namespace Tests\Feature\Learning\Student;

use App\Events\FightRoomUpdated;
use App\Models\Learning\FightRoom;
use App\Models\Learning\GameTopic;
use App\Models\Learning\TypingFightGame;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Testing\TestResponse;
use Laravel\Passport\Passport;
use Tests\TestCase;

/**
 * T82 — Typing Fight with a friend: a room joined with a code, both press Ready, Laravel checks
 * every word and changes both players' health, knock-out / time up / a player gone ends the fight,
 * results saved for both. Every change is sent live (FightRoomUpdated).
 */
class FightRoomTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/web/student/games/rooms';

    private User $host;

    private User $friend;

    protected function setUp(): void
    {
        parent::setUp();
        Event::fake([FightRoomUpdated::class]);
        $this->seedRoles();
        $this->host = $this->userWithRole('student');
        $this->friend = $this->userWithRole('student');
    }

    private function as(User $user): static
    {
        Passport::actingAs($user);

        return $this;
    }

    private function newRoom(): string
    {
        return $this->as($this->host)->postJson(self::URL)->assertCreated()->json('data.code');
    }

    /** A room where both players pressed Ready, with known words, and the countdown is over. */
    private function fight(array $words = ['cat'], int $roundSeconds = 90): FightRoom
    {
        $code = $this->newRoom();
        $this->as($this->friend)->postJson(self::URL."/{$code}/join")->assertOk();
        $this->as($this->host)->postJson(self::URL."/{$code}/ready")->assertOk();
        $this->as($this->friend)->postJson(self::URL."/{$code}/ready")->assertOk()->assertJsonPath('data.status', 'playing');

        $room = FightRoom::where('code', $code)->firstOrFail();
        $room->update([
            'words' => array_map(fn ($w) => ['word' => $w, 'meaning_km' => "km {$w}", 'meaning_en' => null], $words),
            'round_seconds' => $roundSeconds,
        ]);
        $this->travel(4)->seconds(); // after the 3-2-1 countdown

        return $room;
    }

    /** Keys for a word typed right, 100 ms a letter. */
    private function keysFor(string $word, array $wrongFirst = []): array
    {
        $keys = [];
        $ms = 1000;
        foreach ([...$wrongFirst, ...str_split($word)] as $letter) {
            $keys[] = [$ms, $letter];
            $ms += 100;
        }

        return $keys;
    }

    private function word(FightRoom $room, User $user, int $index, array $keys): TestResponse
    {
        $this->travel(1)->seconds();

        return $this->as($user)->postJson(self::URL."/{$room->code}/words", ['index' => $index, 'keys' => $keys]);
    }

    // ── The room ──

    public function test_rooms_need_login(): void
    {
        $this->postJson(self::URL)->assertUnauthorized();
        $this->postJson(self::URL.'/ABCDEF/join')->assertUnauthorized();
    }

    public function test_a_student_makes_a_room_with_a_six_letter_code(): void
    {
        $data = $this->as($this->host)->postJson(self::URL)->assertCreated()->json('data');

        $this->assertMatchesRegularExpression('/^[A-HJ-NP-Z2-9]{6}$/', $data['code']);
        $this->assertSame('waiting', $data['status']);
        $this->assertSame('host', $data['you']);
        $this->assertSame($this->host->id, $data['players']['host']['id']);
        $this->assertNull($data['players']['guest']);
        $this->assertSame([], $data['words']);
        $this->assertNull($data['topic'], 'no topic = Mixed');
    }

    public function test_a_room_with_a_topic_fights_with_its_words(): void
    {
        $animals = GameTopic::where('name_en', 'Animals')->firstOrFail();
        $code = $this->as($this->host)->postJson(self::URL, ['topic' => $animals->id])
            ->assertCreated()
            ->assertJsonPath('data.topic.name_en', 'Animals')
            ->assertJsonPath('data.topic.icon', 'tabler-paw')
            ->json('data.code');
        $this->as($this->friend)->postJson(self::URL."/{$code}/join");
        $this->as($this->host)->postJson(self::URL."/{$code}/ready");

        $words = $this->as($this->friend)->postJson(self::URL."/{$code}/ready")->json('data.words');

        $this->assertEqualsCanonicalizing($animals->words()->pluck('word')->all(), array_column($words, 'word'));
        $this->as($this->host)->postJson(self::URL, ['topic' => 99999])->assertUnprocessable()->assertJsonValidationErrors('topic');
    }

    public function test_a_friend_joins_with_the_code_and_a_third_student_cannot(): void
    {
        $code = $this->newRoom();

        $this->as($this->friend)->postJson(self::URL."/{$code}/join")
            ->assertOk()
            ->assertJsonPath('data.you', 'guest')
            ->assertJsonPath('data.players.guest.id', $this->friend->id);
        Event::assertDispatched(FightRoomUpdated::class, fn ($e) => $e->room->code === $code && $e->broadcastOn()->name === "presence-fight.{$code}");

        $this->as($this->userWithRole('student'))->postJson(self::URL."/{$code}/join")->assertStatus(409);
        $this->as($this->userWithRole('student'))->getJson(self::URL."/{$code}")->assertNotFound();
        $this->as($this->friend)->postJson(self::URL.'/ZZZZZZ/join')->assertNotFound();
    }

    public function test_an_old_room_cannot_be_joined(): void
    {
        $code = $this->newRoom();
        $this->travel(11)->minutes();

        $this->as($this->friend)->postJson(self::URL."/{$code}/join")->assertStatus(410);
    }

    public function test_the_fight_starts_when_both_players_are_ready(): void
    {
        $code = $this->newRoom();
        $this->as($this->host)->postJson(self::URL."/{$code}/ready")->assertUnprocessable(); // no friend yet
        $this->as($this->friend)->postJson(self::URL."/{$code}/join");

        $this->as($this->host)->postJson(self::URL."/{$code}/ready")
            ->assertJsonPath('data.status', 'waiting')
            ->assertJsonPath('data.players.host.ready', true);
        $data = $this->as($this->friend)->postJson(self::URL."/{$code}/ready")->json('data');

        $this->assertSame('playing', $data['status']);
        $this->assertNotEmpty($data['words'], 'the same words for both players');
        $this->assertSame(90, $data['round_seconds']);
        // The 3-2-1 countdown: the round starts 3 seconds later
        $this->assertEqualsWithDelta($data['server_now'] + 3000, $data['started_at'], 100);
        $this->assertSame(100, $data['players']['guest']['hp']);
    }

    // ── Laravel checks every word ──

    public function test_a_word_typed_right_hits_the_friend(): void
    {
        $room = $this->fight(['cat']);

        $this->word($room, $this->host, 0, $this->keysFor('cat'))
            ->assertOk()
            ->assertJsonPath('data.players.guest.hp', 93)
            ->assertJsonPath('data.players.host.hp', 100)
            ->assertJsonPath('data.players.host.word', 1)
            ->assertJsonPath('data.last_hit.by', $this->host->id)
            ->assertJsonPath('data.last_hit.damage', 7);
    }

    public function test_a_super_combo_pauses_the_fight_for_both(): void
    {
        $room = $this->fight(['cat']);
        foreach ([0, 1, 2] as $i) {
            $this->word($room, $this->host, $i, $this->keysFor('cat'))->assertOk();
        }

        // 1 second later the friend is still stunned: the word counts as typed but does no damage
        $this->word($room, $this->friend, 0, $this->keysFor('cat'))
            ->assertOk()
            ->assertJsonPath('data.players.guest.word', 1)
            ->assertJsonPath('data.players.host.hp', 100)
            ->assertJsonPath('data.last_hit.damage', 0);

        // The one who did the ultimate waits too: a word finished during it does no damage
        $this->word($room, $this->host, 3, $this->keysFor('cat'))
            ->assertOk()
            ->assertJsonPath('data.last_hit.damage', 0);

        // After the pause the friend hits again
        $this->travel(1)->seconds();
        $this->word($room, $this->friend, 1, $this->keysFor('cat'))
            ->assertOk()
            ->assertJsonPath('data.players.host.hp', 93);
    }

    public function test_wrong_letters_hit_the_one_who_typed_them(): void
    {
        $room = $this->fight(['cat']);

        $this->word($room, $this->friend, 0, $this->keysFor('cat', wrongFirst: ['x', 'z']))
            ->assertOk()
            ->assertJsonPath('data.players.guest.hp', 94)
            ->assertJsonPath('data.players.host.hp', 93)
            ->assertJsonPath('data.last_hit.mistakes', 2);
    }

    public function test_only_the_next_word_finished_and_not_too_fast(): void
    {
        $room = $this->fight(['cat', 'dog']);

        $this->word($room, $this->host, 1, $this->keysFor('dog'))->assertUnprocessable();
        $this->word($room, $this->host, 0, [[1000, 'c'], [1100, 'a']])->assertUnprocessable()->assertJsonValidationErrors('keys');
        $this->word($room, $this->host, 0, [[1000, 'c'], [1001, 'a'], [1002, 't']])->assertUnprocessable()->assertJsonValidationErrors('keys');
        $this->word($room, $this->host, 0, [[1000, 'C']])->assertUnprocessable()->assertJsonValidationErrors('keys.0.1');
        $this->assertSame(100, $room->refresh()->state['guest']['hp']);
    }

    public function test_no_words_before_the_countdown_ends(): void
    {
        $code = $this->newRoom();
        $this->as($this->friend)->postJson(self::URL."/{$code}/join");
        $this->as($this->host)->postJson(self::URL."/{$code}/ready");
        $this->as($this->friend)->postJson(self::URL."/{$code}/ready");

        $this->as($this->host)->postJson(self::URL."/{$code}/words", ['index' => 0, 'keys' => [[0, 'a']]])->assertUnprocessable();
    }

    public function test_a_knock_out_ends_the_fight_and_saves_both_results(): void
    {
        $room = $this->fight(['cat']);

        // 7, 7, 14 (super punch) … the 12th word knocks the friend out
        for ($i = 0; $i < 12; $i++) {
            $response = $this->word($room, $this->host, $i, $this->keysFor('cat'))->assertOk();
            if ($i % 3 === 2) {
                $this->travel(2)->seconds(); // wait while the super punch's ultimate pauses the fight
            }
        }

        $response->assertJsonPath('data.status', 'finished')
            ->assertJsonPath('data.winner_id', $this->host->id)
            ->assertJsonPath('data.knock_out', true)
            ->assertJsonPath('data.results.host.result', 'win')
            ->assertJsonPath('data.results.guest.result', 'lose')
            ->assertJsonPath('data.best.wins', 1);

        $games = TypingFightGame::where('mode', 'friend')->get()->keyBy('user_id');
        $this->assertCount(2, $games);
        $this->assertSame('win', $games[$this->host->id]->result);
        $this->assertSame($this->friend->id, $games[$this->host->id]->opponent_id);
        $this->assertSame('lose', $games[$this->friend->id]->result);
        $this->assertSame(0, $games[$this->friend->id]->hp_left);

        // A friend game counts for the streak
        $this->as($this->friend)->getJson('/api/web/student/dashboard')->assertJsonPath('data.streak.today_done', true);
        // No more words after the end
        $this->word($room, $this->host, 12, $this->keysFor('cat'))->assertStatus(409);
    }

    public function test_when_time_is_up_more_health_wins(): void
    {
        $room = $this->fight(['cat'], roundSeconds: 30);
        $this->word($room, $this->friend, 0, $this->keysFor('cat'))->assertOk();

        $this->as($this->host)->postJson(self::URL."/{$room->code}/time-up")->assertUnprocessable(); // not yet
        $this->travel(30)->seconds();

        $this->as($this->host)->postJson(self::URL."/{$room->code}/time-up")
            ->assertOk()
            ->assertJsonPath('data.status', 'finished')
            ->assertJsonPath('data.winner_id', $this->friend->id)
            ->assertJsonPath('data.knock_out', false);
    }

    public function test_a_friend_gone_for_15_seconds_loses(): void
    {
        $room = $this->fight();
        $this->as($this->host)->postJson(self::URL."/{$room->code}/claim")->assertUnprocessable(); // still here

        $this->travel(10)->seconds();
        $this->as($this->host)->postJson(self::URL."/{$room->code}/ping")->assertOk();
        $this->travel(10)->seconds();

        $this->as($this->host)->postJson(self::URL."/{$room->code}/claim")
            ->assertOk()
            ->assertJsonPath('data.winner_id', $this->host->id)
            ->assertJsonPath('data.left', 'guest');
    }

    public function test_leaving_during_the_fight_gives_the_win_to_the_friend(): void
    {
        $room = $this->fight();

        $this->as($this->friend)->postJson(self::URL."/{$room->code}/leave")
            ->assertOk()
            ->assertJsonPath('data.status', 'finished')
            ->assertJsonPath('data.winner_id', $this->host->id);
    }

    public function test_a_rematch_goes_back_to_ready(): void
    {
        $room = $this->fight();
        $this->as($this->friend)->postJson(self::URL."/{$room->code}/leave");
        $this->as($this->host)->postJson(self::URL."/{$room->code}/rematch")->assertStatus(410); // the friend left

        $room = $this->fight();
        $this->as($this->host)->postJson(self::URL."/{$room->code}/time-up");
        $this->travel(90)->seconds();
        $this->as($this->host)->postJson(self::URL."/{$room->code}/time-up")->assertJsonPath('data.status', 'finished');

        $this->as($this->friend)->postJson(self::URL."/{$room->code}/rematch")
            ->assertOk()
            ->assertJsonPath('data.status', 'waiting')
            ->assertJsonPath('data.players.host.ready', false)
            ->assertJsonPath('data.players.host.hp', 100);
    }

    /** QA: when the host leaves, the friend cannot start a fight against nobody (and give the host a loss) */
    public function test_a_fight_cannot_start_after_the_host_left(): void
    {
        $code = $this->newRoom();
        $this->as($this->friend)->postJson(self::URL."/{$code}/join")->assertOk();
        $this->as($this->host)->postJson(self::URL."/{$code}/ready")->assertOk();
        $this->as($this->host)->postJson(self::URL."/{$code}/leave")->assertOk();

        $this->as($this->friend)->postJson(self::URL."/{$code}/ready")->assertStatus(410);
        $this->assertSame('waiting', FightRoom::where('code', $code)->value('status'));
    }
}
