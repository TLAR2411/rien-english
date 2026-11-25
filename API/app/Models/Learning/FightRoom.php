<?php

namespace App\Models\Learning;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A Typing Fight room for two students (T81, T82): the host shares the code, the friend joins. */
class FightRoom extends Model
{
    protected $fillable = ['code', 'host_id', 'guest_id', 'status', 'expires_at'];

    protected $casts = [
        'expires_at' => 'datetime',
    ];

    /** The live channel of this room (presence channel: both players see who is there). */
    public function channelName(): string
    {
        return "fight.{$this->code}";
    }

    public function hasPlayer(User $user): bool
    {
        return in_array($user->id, [$this->host_id, $this->guest_id], true);
    }

    public function isOpen(): bool
    {
        return $this->expires_at->isFuture();
    }

    public function host(): BelongsTo
    {
        return $this->belongsTo(User::class, 'host_id');
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guest_id');
    }
}
