<?php

namespace App\Http\Requests\Learning\Student;

use Illuminate\Foundation\Http\FormRequest;

/** Me → Telegram → "Daily reminder" switch (T73): { reminders: true|false }. */
class TelegramRemindersRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'reminders' => ['required', 'boolean'],
        ];
    }
}
