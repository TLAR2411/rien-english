<?php

namespace App\Http\Controllers\Telegram;

use App\Http\Controllers\Controller;
use App\Http\Requests\Telegram\StudentBotUpdateRequest;
use App\Services\Telegram\StudentBot;
use Illuminate\Http\JsonResponse;

/**
 * Telegram calls this for every message to the student bot (T72).
 * Set it up once on the server: `php artisan telegram:set-webhook`.
 */
class StudentBotWebhookController extends Controller
{
    public function __invoke(StudentBotUpdateRequest $request, StudentBot $bot): JsonResponse
    {
        abort_unless($bot->isEnabled(), 404);

        $bot->handle($request->update());

        // Always "ok": anything else makes Telegram send the same message again
        return response()->json(['ok' => true]);
    }
}
