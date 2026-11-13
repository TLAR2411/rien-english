<?php

namespace App\Http\Requests\Learning;

use App\Enums\ReportStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Mark a mistake report fixed / ignored, or open it again. */
class ReportStatusRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(ReportStatus::class)],
        ];
    }
}
