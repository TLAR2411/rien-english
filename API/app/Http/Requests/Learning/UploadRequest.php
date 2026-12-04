<?php

namespace App\Http\Requests\Learning;

use Illuminate\Foundation\Http\FormRequest;

/** One file: its type and size limits come from config/learning.php → uploads.types. */
class UploadRequest extends FormRequest
{
    public function rules(): array
    {
        $types = config('learning.uploads.types');
        $limits = $types[$this->input('type')] ?? null;

        $rules = $limits
            ? ['required', 'file', 'mimes:'.implode(',', $limits['mimes']), 'max:'.$limits['max_kb']]
            : ['required', 'file'];

        // Images: not bigger than 5000 × 5000 pixels (bigger ones need too much memory to resize)
        if ($this->input('type') === 'image') {
            $rules[] = 'dimensions:max_width=5000,max_height=5000';
        }

        return [
            'type' => ['required', 'in:'.implode(',', array_keys($types))],
            'file' => $rules,
        ];
    }
}
