<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** A logged-in user chooses the screen language (config/learning.php → interface_locales). */
class LocaleRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'locale' => ['required', 'string', Rule::in(config('learning.interface_locales'))],
        ];
    }
}
