<?php

namespace App\Http\Requests\Learning;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;

/** Move a row up or down in its list, or to a place (position 1 = first) after a drag. */
class MoveRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'direction' => ['required_without:position', 'in:up,down'],
            'position' => ['required_without:direction', 'integer', 'min:1'],
        ];
    }

    /** Moves a row that uses HasSortOrder the way this request asks. */
    public function applyTo(Model $row): void
    {
        $this->has('position')
            ? $row->moveTo((int) $this->validated('position'))
            : $row->move($this->validated('direction'));
    }
}
