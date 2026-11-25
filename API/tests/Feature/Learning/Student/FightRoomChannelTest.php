<?php

namespace Tests\Feature\Learning\Student;

use App\Models\Learning\FightRoom;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Passport\Passport;
use Tests\TestCase;

/**
 * T81 — live connection: the browser asks POST /api/web/broadcasting/auth before joining a channel.
 * Only the two players of a Typing Fight room may join presence-fight.{code}, while the room is open.
 */
class FightRoomChannelTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/web/broadcasting/auth';

    private User $host;

    private User $friend;

    private FightRoom $room;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        $this->host = $this->userWithRole('student');
        $this->friend = $this->userWithRole('student');
        $this->room = FightRoom::create([
            'code' => 'KX7P2Q',
            'host_id' => $this->host->id,
            'guest_id' => $this->friend->id,
            'expires_at' => now()->addMinutes(10),
        ]);
    }

    private function join(string $channel = 'presence-fight.KX7P2Q'): TestResponse
    {
        return $this->postJson(self::URL, ['socket_id' => '1234.5678', 'channel_name' => $channel]);
    }

    public function test_both_players_of_the_room_may_join_its_channel(): void
    {
        foreach ([$this->host, $this->friend] as $player) {
            Passport::actingAs($player);

            $response = $this->join()->assertOk();

            $this->assertStringStartsWith('test-key:', $response->json('auth'));
            $member = json_decode($response->json('channel_data'), true);
            $this->assertSame((string) $player->id, (string) $member['user_id']);
            $this->assertSame(['id', 'name'], array_keys($member['user_info']), 'only the id and name are shared');
        }
    }

    public function test_another_student_may_not_join(): void
    {
        Passport::actingAs($this->userWithRole('student'));

        $this->join()->assertForbidden();
    }

    public function test_a_visitor_without_login_may_not_join(): void
    {
        $this->join()->assertUnauthorized();
    }

    public function test_a_closed_room_or_an_unknown_code_may_not_be_joined(): void
    {
        Passport::actingAs($this->host);
        $this->join('presence-fight.ZZZZZZ')->assertForbidden();

        $this->room->update(['expires_at' => now()->subMinute()]);
        $this->join()->assertForbidden();
    }

    public function test_the_host_may_join_while_waiting_for_a_friend(): void
    {
        $this->room->update(['guest_id' => null]);
        Passport::actingAs($this->host);
        $this->join()->assertOk();

        Passport::actingAs($this->friend);
        $this->join()->assertForbidden();
    }
}
