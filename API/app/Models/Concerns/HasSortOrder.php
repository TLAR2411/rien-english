<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Rows with a `sort_order` column.
 * - A new row without a sort_order goes to the end of its group.
 * - Model::ordered() lists rows in that order.
 * - $row->move('up' | 'down') swaps it with its neighbour; $row->moveTo(3) puts it in place 3.
 * Override sortGroupColumn() to number rows inside a parent (e.g. lessons per course).
 */
trait HasSortOrder
{
    public static function bootHasSortOrder(): void
    {
        static::creating(function ($model) {
            if ($model->sort_order === null) {
                $model->sort_order = $model->sortSiblings()->max('sort_order') + 1;
            }
        });
    }

    /** Parent column that groups the rows, or null for one list. */
    public function sortGroupColumn(): ?string
    {
        return null;
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /** Rows in the same group as this one. */
    public function sortSiblings(): Builder
    {
        $column = $this->sortGroupColumn();

        return static::query()->when($column, fn ($q) => $q->where($column, $this->{$column}));
    }

    /** Swap this row with the one before ('up') or after ('down') it. Renumbers the group 1, 2, 3 … */
    public function move(string $direction): void
    {
        $this->reorder(function (array $ids, int $from) use ($direction) {
            $to = $direction === 'up' ? $from - 1 : $from + 1;
            if (isset($ids[$to])) {
                [$ids[$from], $ids[$to]] = [$ids[$to], $ids[$from]];
            }

            return $ids;
        });
    }

    /** Put this row at a place in its group (1 = first; past the end = last), e.g. after a drag. */
    public function moveTo(int $position): void
    {
        $this->reorder(function (array $ids, int $from) use ($position) {
            array_splice($ids, $from, 1);
            array_splice($ids, max(0, min($position - 1, count($ids))), 0, [$this->getKey()]);

            return $ids;
        });
    }

    /** Runs $change(ids in order, this row's index) → new ids order, then renumbers the group 1, 2, 3 … */
    private function reorder(callable $change): void
    {
        DB::transaction(function () use ($change) {
            $ids = $this->sortSiblings()->ordered()->lockForUpdate()->pluck('id')->all();
            $from = array_search($this->getKey(), $ids);

            if ($from === false) {
                return;
            }

            foreach ($change($ids, $from) as $position => $id) {
                static::whereKey($id)->update(['sort_order' => $position + 1]);
            }
        });
    }
}
