<?php

declare(strict_types=1);

namespace App\Modules\Role\Services;

use App\Core\Module\Module;
use App\Core\Module\ModuleRegistry;
use App\Modules\Role\Enums\BuiltInRole;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

final class RoleService
{
    private const SORTABLE = ['name', 'users_count', 'permissions_count', 'created_at'];

    public function __construct(
        private readonly ModuleRegistry $registry,
    ) {}

    /**
     * @param  array{search?: ?string, sort?: ?string, direction?: ?string, per_page?: int|string|null}  $filters
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        $sort = in_array($filters['sort'] ?? null, self::SORTABLE, true) ? $filters['sort'] : 'created_at';
        $direction = ($filters['direction'] ?? 'asc') === 'desc' ? 'desc' : 'asc';
        $perPage = min(max((int) ($filters['per_page'] ?? 10), 5), 100);

        return Role::query()
            ->withCount(['users', 'permissions'])
            ->when($filters['search'] ?? null, fn ($query, string $search) => $query->where('name', 'like', "%{$search}%"))
            ->orderBy($sort, $direction)
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString()
            ->through(fn (Role $role): array => $this->present($role));
    }

    /**
     * @return array<string, mixed>
     */
    public function show(Role $role): array
    {
        $role->loadCount('users');

        return [
            ...$this->present($role),
            'permissions' => $role->permissions()->pluck('name')->values()->all(),
        ];
    }

    /**
     * Katalog permission dikelompokkan per modul (untuk matriks hak akses).
     *
     * @return array<int, array{key: string, name: string, group: string, permissions: array<int, array{name: string, label: string}>}>
     */
    public function permissionCatalog(): array
    {
        return $this->registry->enabled()
            ->filter(fn (Module $module): bool => $module->abilities() !== [])
            ->sortBy([fn (Module $m): string => $m->group(), fn (Module $m): int => $m->order()])
            ->map(fn (Module $module): array => [
                'key' => $module->key(),
                'name' => $module->name(),
                'group' => $module->group(),
                'permissions' => collect($module->abilities())
                    ->map(fn (string $label, string $ability): array => [
                        'name' => $module->permission($ability),
                        'label' => $label,
                    ])
                    ->values()
                    ->all(),
            ])
            ->values()
            ->all();
    }

    /**
     * @param  list<string>  $permissions
     */
    public function create(string $name, array $permissions): Role
    {
        return DB::transaction(function () use ($name, $permissions): Role {
            $role = Role::query()->create(['name' => $name, 'guard_name' => 'web']);
            $role->syncPermissions($this->validPermissions($permissions));

            return $role;
        });
    }

    /**
     * Role bawaan: nama dikunci. Super Admin: permission dikunci (akses penuh).
     *
     * @param  list<string>  $permissions
     */
    public function update(Role $role, string $name, array $permissions): Role
    {
        return DB::transaction(function () use ($role, $name, $permissions): Role {
            if (! BuiltInRole::isBuiltIn($role->name)) {
                $role->update(['name' => $name]);
            }

            if ($role->name !== BuiltInRole::SuperAdmin->value) {
                $role->syncPermissions($this->validPermissions($permissions));
            }

            return $role;
        });
    }

    public function delete(Role $role): void
    {
        if (BuiltInRole::isBuiltIn($role->name)) {
            throw ValidationException::withMessages([
                'role' => 'Role bawaan sistem tidak dapat dihapus.',
            ]);
        }

        if ($role->users()->exists()) {
            throw ValidationException::withMessages([
                'role' => 'Role masih dipakai pengguna. Pindahkan pengguna ke role lain terlebih dahulu.',
            ]);
        }

        DB::transaction(fn () => $role->delete());
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Role $role): array
    {
        $builtIn = BuiltInRole::tryFrom($role->name);

        return [
            'id' => $role->id,
            'name' => $role->name,
            'label' => BuiltInRole::labelFor($role->name),
            'is_builtin' => $builtIn !== null,
            'is_locked' => $builtIn === BuiltInRole::SuperAdmin,
            'users_count' => (int) ($role->users_count ?? 0),
            'permissions_count' => $builtIn === BuiltInRole::SuperAdmin
                ? count($this->registry->permissions())
                : (int) ($role->permissions_count ?? 0),
        ];
    }

    /**
     * Hanya permission yang terdaftar di modul yang boleh disimpan.
     *
     * @param  list<string>  $permissions
     * @return list<string>
     */
    private function validPermissions(array $permissions): array
    {
        return array_values(array_intersect($permissions, $this->registry->permissions()));
    }
}
