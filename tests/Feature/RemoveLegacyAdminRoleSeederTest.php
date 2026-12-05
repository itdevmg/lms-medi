<?php

declare(strict_types=1);

use App\Models\User;
use Database\Seeders\RemoveLegacyAdminRoleSeeder;
use Database\Seeders\RolePermissionSeeder;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    $this->seed(RolePermissionSeeder::class);
});

it('removes an unused legacy admin role and is idempotent', function (): void {
    Role::findOrCreate('admin', 'web')->givePermissionTo('dashboard.view');

    $this->seed(RemoveLegacyAdminRoleSeeder::class);
    $this->seed(RemoveLegacyAdminRoleSeeder::class);

    expect(Role::where('name', 'admin')->exists())->toBeFalse()
        ->and(Role::where('name', 'super_admin')->exists())->toBeTrue();
});

it('keeps the admin role when a user still has it', function (): void {
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate('admin', 'web'));

    $this->seed(RemoveLegacyAdminRoleSeeder::class);

    expect(Role::where('name', 'admin')->exists())->toBeTrue();
});
