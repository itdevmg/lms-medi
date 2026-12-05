<?php

declare(strict_types=1);

namespace App\Core\Support;

use Illuminate\Database\Eloquent\Model;

/** Penelusuran pohon self-referencing (pohon induk–anak). Murni data, tanpa UI. */
final class TreeWalker
{
    /**
     * Seluruh id turunan secara rekursif (satu query per level). Aman terhadap data siklik.
     *
     * @param  class-string<Model>  $model
     * @return list<int>
     */
    public static function descendantIds(string $model, int $id, string $parentColumn = 'parent_id'): array
    {
        $all = [];
        $level = [$id];

        do {
            $found = $model::query()->whereIn($parentColumn, $level)->pluck('id')->all();
            $level = array_values(array_diff($found, $all, [$id]));
            $all = [...$all, ...$level];
        } while ($level !== []);

        return $all;
    }
}
