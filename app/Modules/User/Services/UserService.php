<?php

declare(strict_types=1);

namespace App\Modules\User\Services;

use App\Models\User;
use App\Modules\Audit\Services\ActivityLogger;
use App\Modules\Role\Enums\BuiltInRole;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

final class UserService
{
    private const SORTABLE = ['name', 'email', 'created_at'];

    private const SUPER = 'super_admin';

    public function __construct(
        private readonly ActivityLogger $audit,
    ) {}

    /**
     * @param  array{search?: ?string, role?: ?string, sort?: ?string, direction?: ?string, per_page?: int|string|null}  $filters
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function paginate(User $actor, array $filters): LengthAwarePaginator
    {
        $sort = in_array($filters['sort'] ?? null, self::SORTABLE, true) ? $filters['sort'] : 'created_at';
        $direction = ($filters['direction'] ?? 'desc') === 'asc' ? 'asc' : 'desc';
        $perPage = min(max((int) ($filters['per_page'] ?? 10), 5), 100);

        return User::query()
            ->with('roles:id,name')
            ->when($filters['search'] ?? null, fn ($q, string $s) => $q->where(
                fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%"),
            ))
            ->when($filters['role'] ?? null, fn ($q, string $role) => $q->role($role))
            ->orderBy($sort, $direction)
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString()
            ->through(fn (User $user): array => $this->present($user, $actor));
    }

    /**
     * @return array<string, mixed>
     */
    public function show(User $user, User $actor): array
    {
        return $this->present($user->loadMissing('roles:id,name'), $actor);
    }

    /**
     * Role yang boleh dipilih actor. Hanya Super Admin yang boleh memberi role Super Admin.
     *
     * @return array<int, array{value: string, label: string}>
     */
    public function roleOptions(User $actor): array
    {
        return Role::query()
            ->when(! $this->isSuper($actor), fn ($q) => $q->where('name', '!=', self::SUPER))
            ->orderBy('id')
            ->pluck('name')
            ->map(fn (string $name): array => ['value' => $name, 'label' => BuiltInRole::labelFor($name)])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $actor, array $data): User
    {
        $this->assertCanGrant($actor, $data['role']);

        return DB::transaction(function () use ($actor, $data): User {
            // Password dari admin bersifat sementara: pengguna wajib menggantinya saat login pertama.
            $user = (new User([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
            ]))->forceFill(['must_change_password' => true, 'is_active' => $data['is_active'] ?? true]);
            $user->save();
            $user->assignRole($data['role']);

            $this->audit->log('user', 'user.created', $user, [
                'new' => ['name' => $user->name, 'email' => $user->email, 'role' => $data['role'], 'is_active' => $user->is_active],
            ], $actor);

            return $user;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $actor, User $user, array $data): User
    {
        $user->loadMissing('roles:id,name');
        $oldRole = $user->roles->pluck('name')->first();
        $newRole = $data['role'];

        if ($newRole !== $oldRole) {
            $this->assertCanGrant($actor, $newRole);
        }
        $newActive = (bool) ($data['is_active'] ?? $user->is_active);
        $deactivating = $user->is_active && ! $newActive;

        if ($deactivating && $actor->is($user)) {
            throw ValidationException::withMessages(['user' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.']);
        }

        $losesSuperAdmin = $oldRole === self::SUPER && ($newRole !== self::SUPER || $deactivating);
        if ($losesSuperAdmin) {
            $this->assertNotLastSuperAdmin($user);
        }

        return DB::transaction(function () use ($actor, $user, $data, $oldRole, $newRole, $newActive, $deactivating): User {
            $old = ['name' => $user->name, 'email' => $user->email, 'role' => $oldRole, 'is_active' => $user->is_active];

            $user->fill(['name' => $data['name'], 'email' => $data['email']]);
            $user->is_active = $newActive;
            $passwordChanged = filled($data['password'] ?? null);
            if ($passwordChanged) {
                $user->password = $data['password'];
                $user->must_change_password = ! $actor->is($user);
            }
            $user->save();

            if ($newRole !== $oldRole) {
                $user->syncRoles([$newRole]);
            }

            $new = ['name' => $user->name, 'email' => $user->email, 'role' => $newRole, 'is_active' => $user->is_active];
            if ($old !== $new) {
                $this->audit->log('user', 'user.updated', $user, ['old' => $old, 'new' => $new], $actor);
            }

            if ($passwordChanged) {
                $this->audit->log('user', 'user.password_changed', $user, [], $actor);
            }

            // Sesi lama harus mati saat password atau hak akses berubah.
            if ($passwordChanged || $newRole !== $oldRole || $deactivating) {
                $this->invalidateSessions($user);
            }

            return $user;
        });
    }

    /**
     * Soft delete + terminasi seluruh sesi aktif.
     */
    public function delete(User $actor, User $user): void
    {
        if ($actor->is($user)) {
            throw ValidationException::withMessages(['user' => 'Anda tidak dapat menghapus akun Anda sendiri.']);
        }

        if ($user->hasRole(self::SUPER)) {
            $this->assertNotLastSuperAdmin($user);
        }

        DB::transaction(function () use ($actor, $user): void {
            $this->audit->log('user', 'user.deleted', $user, [
                'old' => ['name' => $user->name, 'email' => $user->email],
            ], $actor);

            $user->delete();
            $this->invalidateSessions($user);
        });
    }

    private function isSuper(User $user): bool
    {
        return $user->hasRole(self::SUPER);
    }

    /** Cegah privilege escalation: hanya Super Admin yang boleh memberi role Super Admin. */
    private function assertCanGrant(User $actor, string $role): void
    {
        if ($role === self::SUPER && ! $this->isSuper($actor)) {
            throw ValidationException::withMessages(['role' => 'Hanya Super Admin yang dapat menetapkan role Super Admin.']);
        }
    }

    private function assertNotLastSuperAdmin(User $user): void
    {
        $others = User::role(self::SUPER)->where('is_active', true)->whereKeyNot($user->getKey())->count();

        if ($others === 0) {
            throw ValidationException::withMessages(['user' => 'Tidak dapat menghapus, menurunkan, atau menonaktifkan Super Admin terakhir.']);
        }
    }

    private function invalidateSessions(User $user): void
    {
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->getKey())->delete();
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function present(User $user, User $actor): array
    {
        $role = $user->roles->pluck('name')->first();

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $role,
            'role_label' => $role ? BuiltInRole::labelFor($role) : null,
            'is_active' => $user->is_active,
            'is_self' => $actor->is($user),
            'can_manage' => $role !== self::SUPER || $this->isSuper($actor),
            'created_at' => $user->created_at?->utc()->toIso8601String(),
        ];
    }
}
