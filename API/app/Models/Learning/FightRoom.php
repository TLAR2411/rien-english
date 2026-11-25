<?php

namespace App\Models\Learning;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A Typing Fight room for two students (T81, T82): the host shares the code, the friend joins.
 * status: waiting (in the room, pressing Ready) → playing → finished (→ waiting again for a rematch).
 * state: { host: player, guest: player, seq, last_hit } — see TypingFightRooms::newPlayer().
 */
class FightRoom extends Model
{
    public const SIDES = ['host', 'guest'];

    // Milliseconds are kept (started_at): both players' 3-2-1 countdowns end at the same moment
    protected $dateFormat = 'Y-m-d H:i:s.v';

    protected $fillable = [
        'code', 'host_id', 'guest_id', 'level_id', 'game_topic_id', 'status', 'round_seconds', 'words', 'state',
        'started_at', 'finished_at', 'winner_id', 'knock_out', 'expires_at',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
        'words' => 'array',
        'state' => 'array',
        'knock_out' => 'boolean',
        'round_seconds' => 'integer',
    ];

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    /** The live channel of this room (presence channel: both players see who is there). */
    public function channelName(): string
    {
        return "fight.{$this->code}";
    }

    public function hasPlayer(User $user): bool
    {
        return in_array($user->id, [$this->host_id, $this->guest_id], true);
    }

    /** "host" or "guest" for a player of this room (null for anyone else). */
    public function sideOf(User $user): ?string
    {
        return match ($user->id) {
            $this->host_id => 'host',
            $this->guest_id => 'guest',
            default => null,
        };
    }

    public static function otherSide(string $side): string
    {
        return $side === 'host' ? 'guest' : 'host';
    }

    public function playerId(string $side): ?int
    {
        return $side === 'host' ? $this->host_id : $this->guest_id;
    }

    public function isOpen(): bool
    {
        return $this->expires_at->isFuture() || $this->status === 'playing';
    }

    public function host(): BelongsTo
    {
        return $this->belongsTo(User::class, 'host_id');
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guest_id');
    }

    public function level(): BelongsTo
    {
        return $this->belongsTo(Level::class);
    }

    /** The topic of the room's fights (T85); null = Mixed. */
    public function topic(): BelongsTo
    {
        return $this->belongsTo(GameTopic::class, 'game_topic_id');
    }
}
