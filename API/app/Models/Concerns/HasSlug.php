<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

/**
 * Fills `slug` (the URL name, e.g. "present-simple") from slugSource() when it is empty,
 * and keeps it unique: "present-simple", "present-simple-2", …
 */
trait HasSlug
{
    abstract protected function slugSource(): ?string;

    public static function bootHasSlug(): void
    {
        static::saving(function ($model) {
            $model->slug = $model->uniqueSlug(Str::slug($model->slug ?: $model->slugSource()) ?: 'item');
        });
    }

    /** The slug column's length: a long title is cut so "-2", "-3" … still fit. */
    private function slugMaxLength(): int
    {
        return 255;
    }

    private function uniqueSlug(string $base): string
    {
        $slug = $base = rtrim(substr($base, 0, $this->slugMaxLength()), '-');

        for ($i = 2; $this->slugTaken($slug); $i++) {
            $suffix = "-{$i}";
            $slug = rtrim(substr($base, 0, $this->slugMaxLength() - strlen($suffix)), '-').$suffix;
        }

        return $slug;
    }

    private function slugTaken(string $slug): bool
    {
        return static::query()
            ->where('slug', $slug)
            ->when($this->exists, fn ($q) => $q->whereKeyNot($this->getKey()))
            ->exists();
    }
}
