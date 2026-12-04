<?php

namespace App\Http\Controllers\Api\Learning\Student;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Http\Requests\Learning\Student\TelegramRemindersRequest;
use App\Services\Telegram\StudentBot;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Connect Telegram in Me (T72): status, a one-time link to the bot, disconnect; the daily reminder switch (T73). */
class TelegramController extends Controller
{
    use ApiResponses;

    /** { enabled, connected, connected_at, bot_username } — Me asks again while the student is in Telegram. */
    public function show(Request $request, StudentBot $bot): JsonResponse
    {
        return $this->ok($bot->status($request->user()));
    }

    /** { url, expires_at }: open it, press Start in Telegram, and this account is connected. */
    public function link(Request $request, StudentBot $bot): JsonResponse
    {
        abort_unless($bot->isEnabled(), 404);

        return $this->ok($bot->link($request->user()), code: 201);
    }

    /** Daily reminder on / off for this student. */
    public function reminders(TelegramRemindersRequest $request, StudentBot $bot): JsonResponse
    {
        $bot->setReminders($request->user(), $request->boolean('reminders'));

        return $this->ok($bot->status($request->user()));
    }

    public function destroy(Request $request, StudentBot $bot): JsonResponse
    {
        $bot->disconnect($request->user());

        return $this->ok($bot->status($request->user()->refresh()));
    }
}
