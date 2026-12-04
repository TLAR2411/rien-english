<?php

use App\Broadcasting\FightRoomChannel;
use Illuminate\Support\Facades\Broadcast;

/*
| Live channels (Laravel Reverb, T81). The browser joins them after
| POST /api/web/broadcasting/auth (logged in with the Passport token, see bootstrap/app.php).
*/

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
}, ['guards' => ['api']]);

// Typing Fight with a friend: only the two players of the room (presence channel)
Broadcast::channel('fight.{code}', FightRoomChannel::class, ['guards' => ['api']]);
