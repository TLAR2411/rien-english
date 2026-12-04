<?php

namespace App\Broadcasting;

use App\Models\Learning\FightRoom;
use App\Models\User;

/**
 * Live channel of a Typing Fight room (T81): presence-fight.{code}.
 * Only the two players of the room may join, and only while the room is open.
 * Both players then see who is in the room (name only) — never an email or other data.
 */
class FightRoomChannel
{
    /** @return array{id: int, name: string}|false */
    public function join(User $user, string $code): array|false
    {
        $room = FightRoom::where('code', strtoupper($code))->first();

        if (! $room || ! $room->isOpen() || ! $room->hasPlayer($user)) {
            return false;
        }

        return ['id' => $user->id, 'name' => $user->name_en ?: ($user->name_kh ?: '')];
    }
}
