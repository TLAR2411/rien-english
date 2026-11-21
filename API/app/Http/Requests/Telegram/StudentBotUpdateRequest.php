<?php

namespace App\Http\Requests\Telegram;

use Illuminate\Foundation\Http\FormRequest;

/**
 * A message Telegram sends to the student bot's webhook (T72).
 * Only Telegram knows the secret (we gave it with `telegram:set-webhook`):
 * a request without it is refused.
 */
class StudentBotUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        $secret = (string) config('services.telegram_student.webhook_secret');

        return $secret !== '' && hash_equals($secret, (string) $this->header('X-Telegram-Bot-Api-Secret-Token'));
    }

    public function rules(): array
    {
        return [
            'update_id' => ['required', 'integer'],
            'message' => ['sometimes', 'array'],
            'message.text' => ['sometimes', 'nullable', 'string', 'max:4096'],
            'message.chat' => ['required_with:message', 'array'],
            'message.chat.id' => ['required_with:message', 'integer'],
            'message.chat.type' => ['required_with:message', 'string', 'max:20'],
        ];
    }

    /** Only the parts the bot reads. */
    public function update(): array
    {
        return $this->safe()->only(['update_id', 'message']);
    }
}
