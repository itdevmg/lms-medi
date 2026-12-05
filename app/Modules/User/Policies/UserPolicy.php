<?php

declare(strict_types=1);

namespace App\Modules\User\Policies;

use App\Models\User;
use App\Modules\Role\Enums\BuiltInRole;

/**
 * Aturan berbasis target. Izin umum (`user.update`, `user.delete`) dijaga middleware rute;
 * di sini hanya aturan "siapa boleh menyentuh akun siapa". Super Admin lolos lewat Gate::before.
 */
final class UserPolicy
{
    public function update(User $actor, User $target): bool
    {
        return ! $this->isSuperAdmin($target);
    }

    public function delete(User $actor, User $target): bool
    {
        return ! $this->isSuperAdmin($target);
    }

    private function isSuperAdmin(User $user): bool
    {
        return $user->hasRole(BuiltInRole::SuperAdmin->value);
    }
}
