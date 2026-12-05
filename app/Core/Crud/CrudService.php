<?php

declare(strict_types=1);

namespace App\Core\Crud;

use App\Core\Scope\ScopeContext;
use App\Models\User;
use App\Modules\Audit\Services\ActivityLogger;
use Closure;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Kerangka CRUD untuk entitas master sederhana (Template Method): daftar ber-paginasi/cari/urut, simpan,
 * ubah, dan hapus (soft delete) dalam transaksi + audit. Aturan bisnis khusus entitas ditaruh di hook
 * `guardSave()` / `guardDelete()`; tidak ada urusan tampilan di sini.
 *
 * @template TModel of Model
 */
abstract class CrudService
{
    public function __construct(
        protected readonly ActivityLogger $audit,
    ) {}

    /** @return class-string<TModel> */
    abstract protected function model(): string;

    /** Nama kanal audit, mis. "organization". */
    protected const string LOG_NAME = '';

    /** Awalan deskripsi audit, mis. "organization" → "organization.created". */
    protected const string ENTITY = '';

    /** Kolom yang dicari lewat `search`. */
    protected const array SEARCHABLE = ['name'];

    /** Kolom yang boleh dipakai mengurutkan. */
    protected const array SORTABLE = ['name', 'created_at'];

    protected const string DEFAULT_SORT = 'name';

    /** Kolom yang boleh difilter dengan kesamaan persis lewat query string. */
    protected const array FILTERABLE = [];

    /** Relasi yang dimuat di muka (mencegah N+1). */
    protected const array WITH = [];

    /**
     * @param  TModel  $record
     * @return array<string, mixed>
     */
    abstract protected function present(Model $record): array;

    /**
     * Aturan bisnis sebelum simpan. Lempar ValidationException bila dilanggar.
     *
     * @param  array<string, mixed>  $data
     * @param  TModel|null  $record  null saat membuat
     */
    protected function guardSave(array $data, ?Model $record): void {}

    /** @param  TModel  $record */
    protected function guardDelete(Model $record): void {}

    /**
     * Atribut yang ditetapkan sistem saat membuat (di luar input pengguna), mis. status awal dan pembuat.
     *
     * @return array<string, mixed>
     */
    protected function creationAttributes(User $actor): array
    {
        return [];
    }

    /**
     * Dipanggil di dalam transaksi setelah record tersimpan (mis. menyinkronkan relasi pivot).
     *
     * @param  TModel  $record
     * @param  array<string, mixed>  $data
     */
    protected function afterSave(Model $record, array $data): void {}

    /**
     * @param  array<string, mixed>  $filters
     * @param  (Closure(Builder<TModel>): mixed)|null  $scope  pembatas tambahan (mis. hanya milik pengguna)
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function paginate(array $filters, ?Closure $scope = null): LengthAwarePaginator
    {
        $sort = in_array($filters['sort'] ?? null, static::SORTABLE, true) ? $filters['sort'] : static::DEFAULT_SORT;
        $direction = ($filters['direction'] ?? 'asc') === 'desc' ? 'desc' : 'asc';
        $perPage = min(max((int) ($filters['per_page'] ?? 10), 5), 100);

        $query = $this->model()::query()->with(static::WITH);
        if ($scope !== null) {
            $scope($query);
        }

        return $query
            ->when($filters['search'] ?? null, function ($query, string $search): void {
                $query->where(function ($where) use ($search): void {
                    foreach (static::SEARCHABLE as $column) {
                        $where->orWhere($column, 'like', "%{$search}%");
                    }
                });
            })
            ->where(function ($query) use ($filters): void {
                foreach (static::FILTERABLE as $column) {
                    if (filled($filters[$column] ?? null)) {
                        $query->where($column, $filters[$column]);
                    }
                }
            })
            ->orderBy($sort, $direction)
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString()
            ->through(fn ($record): array => $this->present($record));
    }

    /**
     * @return array<string, mixed>
     */
    public function show(int $id, ?User $actor = null): array
    {
        $record = $this->find($id);
        $this->auditCrossScope($record, $actor, 'view');

        return $this->present($record);
    }

    /** @return TModel */
    public function find(int $id): Model
    {
        return $this->model()::query()->with(static::WITH)->findOrFail($id);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return TModel
     */
    public function create(array $data, User $actor): Model
    {
        $this->guardSave($data, null);

        return DB::transaction(function () use ($data, $actor): Model {
            $record = new ($this->model());
            $record->fill($data)->forceFill($this->creationAttributes($actor))->save();
            $this->afterSave($record, $data);
            $this->auditCrossScope($record, $actor, 'create');

            $this->audit->log(static::LOG_NAME, static::ENTITY.'.created', $record, ['new' => $this->snapshot($record)], $actor);

            return $record;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return TModel
     */
    public function update(int $id, array $data, User $actor): Model
    {
        $record = $this->find($id);
        $this->auditCrossScope($record, $actor, 'update');
        $this->guardSave($data, $record);

        return DB::transaction(function () use ($record, $data, $actor): Model {
            $old = $this->snapshot($record);
            $record->fill($data)->save();
            $this->afterSave($record, $data);
            $new = $this->snapshot($record);

            if ($old !== $new) {
                $this->audit->log(static::LOG_NAME, static::ENTITY.'.updated', $record, ['old' => $old, 'new' => $new], $actor);
            }

            return $record;
        });
    }

    public function delete(int $id, User $actor): void
    {
        $record = $this->find($id);
        $this->auditCrossScope($record, $actor, 'delete');
        $this->guardDelete($record);

        DB::transaction(function () use ($record, $actor): void {
            $this->audit->log(static::LOG_NAME, static::ENTITY.'.deleted', $record, ['old' => $this->snapshot($record)], $actor);

            $record->delete(); // soft delete
        });
    }

    /**
     * Akses lintas cabang (laporan v2.2): peran pusat yang menyentuh data di luar cakupannya sendiri dicatat
     * di audit. Hanya untuk satu rekaman (lihat/tambah/ubah/hapus), bukan daftar.
     */
    protected function auditCrossScope(Model $record, ?User $actor, string $action): void
    {
        if ($actor === null || ! array_key_exists('organization_id', $record->getAttributes())) {
            return;
        }

        $scope = app(ScopeContext::class)->for($actor);
        $organization = $record->getAttribute('organization_id');
        $branch = $record->getAttribute('branch_id');

        if (! $scope->central || $scope->coversOwn($organization, $branch)) {
            return;
        }

        $this->audit->log('scope', 'scope.cross_branch_access', $record, [
            'new' => ['action' => $action, 'entity' => static::ENTITY, 'organization_id' => $organization, 'branch_id' => $branch],
        ], $actor);
    }

    /** @return array<string, mixed> */
    protected function snapshot(Model $record): array
    {
        return Arr::only($record->getAttributes(), $record->getFillable());
    }
}
