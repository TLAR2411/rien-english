<?php

namespace App\Events;

use App\Models\Learning\FightRoom;
use App\Services\Learning\TypingFightRooms;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Typing Fight with a friend (T82): something changed in a room (a player joined, pressed Ready,
 * typed a word, won…). Sent at once through Reverb to both players (presence-fight.{code}),
 * as "fight.updated" with the room as both players may see it.
 */
class FightRoomUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(public FightRoom $room) {}

    public function broadcastOn(): PresenceChannel
    {
        return new PresenceChannel($this->room->channelName());
    }

    public function broadcastAs(): string
    {
        return 'fight.updated';
    }

    public function broadcastWith(): array
    {
        return app(TypingFightRooms::class)->view($this->room);
    }
}
