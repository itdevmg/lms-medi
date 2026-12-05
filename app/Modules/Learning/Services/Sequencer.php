<?php

declare(strict_types=1);

namespace App\Modules\Learning\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/** Urutan item bersaudara (modul/lesson/materi): posisi berikutnya dan pertukaran dengan tetangga. */
final class Sequencer
{
    /** @param  Builder<covariant Model>  $siblings */
    public function next(Builder $siblings): int
    {
        return (int) $siblings->max('position') + 1;
    }

    /**
     * Menukar posisi dengan tetangga langsung ('up' = naik). False bila sudah di ujung.
     *
     * @param  Builder<covariant Model>  $siblings  semua item bersaudara termasuk $item
     */
    public function move(Model $item, Builder $siblings, string $direction): bool
    {
        $up = $direction === 'up';

        $neighbor = (clone $siblings)
            ->where('position', $up ? '<' : '>', $item->getAttribute('position'))
            ->orderBy('position', $up ? 'desc' : 'asc')
            ->first();

        if ($neighbor === null) {
            return false;
        }

        DB::transaction(function () use ($item, $neighbor): void {
            $mine = $item->getAttribute('position');
            $item->forceFill(['position' => $neighbor->getAttribute('position')])->save();
            $neighbor->forceFill(['position' => $mine])->save();
        });

        return true;
    }
}
