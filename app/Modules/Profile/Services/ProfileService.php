<?php

declare(strict_types=1);

namespace App\Modules\Profile\Services;

use App\Models\User;
use App\Modules\Audit\Services\ActivityLogger;
use App\Modules\Role\Enums\BuiltInRole;
use Illuminate\Support\Facades\DB;

final class ProfileService
{
    public function __construct(
        private readonly ActivityLogger $audit,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function show(User $user): array
    {
        $name = $user->roles()->orderBy('id')->value('name');
        $role = is_string($name) ? $name : null;

        return [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $role,
            'role_label' => $role ? BuiltInRole::labelFor($role) : null,
        ];
    }

    public function updateName(User $user, string $name): void
    {
        if ($user->name === $name) {
            return;
        }

        DB::transaction(function () use ($user, $name): void {
            $old = $user->name;
            $user->forceFill(['name' => $name])->save();

            $this->audit->log('user', 'user.profile_updated', $user, ['old' => ['name' => $old], 'new' => ['name' => $name]], $user);
        });
    }
}
