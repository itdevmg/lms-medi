<?php

declare(strict_types=1);

namespace App\Modules\Learning\Services;

use App\Models\User;
use App\Modules\Audit\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Perilaku bersama item kerangka konten (modul, lesson, materi): sisip di akhir, ubah, hapus (soft delete),
 * pindah urutan, dan terbitkan/tarik. Semua dalam transaksi dan tercatat di audit.
 */
abstract class OutlineItemService
{
    public function __construct(
        protected readonly ActivityLogger $audit,
        protected readonly Sequencer $sequence,
    ) {}

    /** Awalan deskripsi audit, mis. "module" → "module.created". */
    abstract protected function entity(): string;

    /**
     * Semua item bersaudara dari $item (induk yang sama).
     *
     * @return Builder<covariant Model>
     */
    abstract protected function siblings(Model $item): Builder;

    abstract public function find(int $id): Model;

    /** Course pemilik item (dasar otorisasi). */
    abstract public function courseIdOf(Model $item): int;

    /** Class pemilik item (materi lokal); null = item inti. */
    public function classIdOf(Model $item): ?int
    {
        return null;
    }

    protected function guardDelete(Model $item): void {}

    /**
     * Menyisipkan item baru di urutan terakhir, belum diterbitkan.
     *
     * @param  array<string, mixed>  $attributes  atribut sistem (induk, pembuat, dst.)
     * @param  array<string, mixed>  $data  input pengguna (hanya atribut Fillable yang terisi)
     * @param  Builder<covariant Model>  $siblings
     */
    protected function insert(Model $item, Builder $siblings, array $attributes, array $data, User $actor): Model
    {
        return DB::transaction(function () use ($item, $siblings, $attributes, $data, $actor): Model {
            $item->fill($data)->forceFill($attributes + ['position' => $this->sequence->next($siblings), 'is_published' => false])->save();

            $this->audit->log('learning', $this->entity().'.created', $item, ['new' => $this->snapshot($item)], $actor);

            return $item;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $attributes  atribut sistem tambahan (mis. metadata berkas)
     */
    protected function persist(Model $item, array $data, User $actor, array $attributes = []): void
    {
        DB::transaction(function () use ($item, $data, $actor, $attributes): void {
            $old = $this->snapshot($item);
            $item->fill($data)->forceFill($attributes)->save();
            $new = $this->snapshot($item);

            if ($old !== $new) {
                $this->audit->log('learning', $this->entity().'.updated', $item, ['old' => $old, 'new' => $new], $actor);
            }
        });
    }

    public function delete(Model $item, User $actor): void
    {
        $this->guardDelete($item);

        DB::transaction(function () use ($item, $actor): void {
            $this->audit->log('learning', $this->entity().'.deleted', $item, ['old' => $this->snapshot($item)], $actor);

            $item->delete(); // soft delete; berkas fisik tidak pernah dihapus tanpa izin pengguna
        });
    }

    public function move(Model $item, string $direction, User $actor): void
    {
        if ($this->sequence->move($item, $this->siblings($item), $direction)) {
            $this->audit->log('learning', $this->entity().'.moved', $item, ['new' => ['direction' => $direction]], $actor);
        }
    }

    public function setPublished(Model $item, bool $published, User $actor): void
    {
        if ((bool) $item->getAttribute('is_published') === $published) {
            return;
        }

        DB::transaction(function () use ($item, $published, $actor): void {
            $item->forceFill(['is_published' => $published])->save();

            $this->audit->log('learning', $this->entity().($published ? '.published' : '.unpublished'), $item, [], $actor);
        });
    }

    /** @return array<string, mixed> */
    protected function snapshot(Model $item): array
    {
        return Arr::except(Arr::only($item->getAttributes(), $item->getFillable()), ['body']) + ($item->getAttribute('body') !== null ? ['body_length' => strlen((string) $item->getAttribute('body'))] : []);
    }
}
