<?php

declare(strict_types=1);

use App\Models\User;
use Database\Seeders\RemoveLegacyRoleAndPermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    $this->seed(RolePermissionSeeder::class);
});

it('removes the unused admin_unit role and the learner.join permission, idempotently', function (): void {
    Role::findOrCreate('admin_unit', 'web')->givePermissionTo('dashboard.view');
    Role::findByName('student')->givePermissionTo(Permission::findOrCreate('learner.join', 'web'));

    $this->seed(RemoveLegacyRoleAndPermissionSeeder::class);
    $this->seed(RemoveLegacyRoleAndPermissionSeeder::class);

    expect(Role::where('name', 'admin_unit')->exists())->toBeFalse()
        ->and(Permission::where('name', 'learner.join')->exists())->toBeFalse()
        ->and(Role::findByName('student')->hasPermissionTo('learner.view'))->toBeTrue()
        ->and(Role::where('name', 'super_admin')->exists())->toBeTrue();
});

it('keeps admin_unit while a user still holds it', function (): void {
    User::factory()->create()->assignRole(Role::findOrCreate('admin_unit', 'web'));

    $this->seed(RemoveLegacyRoleAndPermissionSeeder::class);

    expect(Role::where('name', 'admin_unit')->exists())->toBeTrue();
});
