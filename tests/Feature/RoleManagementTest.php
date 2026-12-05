<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Role\Enums\BuiltInRole;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->withoutVite();
    $this->seed(RolePermissionSeeder::class);
});

function userWithRole(string $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

it('seeds all six built-in roles', function (): void {
    foreach (BuiltInRole::names() as $name) {
        expect(Role::where('name', $name)->exists())->toBeTrue();
    }
});

it('gives super admin every permission through the gate', function (): void {
    $admin = userWithRole(BuiltInRole::SuperAdmin->value);

    expect($admin->can('role.delete'))->toBeTrue()
        ->and($admin->can('anything.unregistered'))->toBeTrue();
});

it('lets super admin open the role list', function (): void {
    $this->actingAs(userWithRole(BuiltInRole::SuperAdmin->value))
        ->get('/admin/roles')
        ->assertOk();
});

it('forbids roles without role.view', function (string $role): void {
    $this->actingAs(userWithRole($role))
        ->get('/admin/roles')
        ->assertForbidden();
})->with([
    BuiltInRole::Instructor->value,
    BuiltInRole::Student->value,
]);

it('creates a custom role and ignores unregistered permissions', function (): void {
    $this->actingAs(userWithRole(BuiltInRole::SuperAdmin->value))
        ->post('/admin/roles', [
            'name' => 'kepala_unit',
            'permissions' => ['dashboard.view', 'hack.everything'],
        ])
        ->assertRedirect('/admin/roles');

    $role = Role::findByName('kepala_unit');
    expect($role->permissions->pluck('name')->all())->toBe(['dashboard.view']);
});

it('rejects invalid or built-in role names', function (string $name): void {
    $this->actingAs(userWithRole(BuiltInRole::SuperAdmin->value))
        ->post('/admin/roles', ['name' => $name])
        ->assertSessionHasErrors('name');
})->with(['Has Space', 'UPPER', 'instructor', 'super_admin']);

it('keeps built-in role names and super admin permissions locked', function (): void {
    $admin = userWithRole(BuiltInRole::SuperAdmin->value);
    $superAdmin = Role::findByName(BuiltInRole::SuperAdmin->value);
    $before = $superAdmin->permissions()->count();

    $this->actingAs($admin)
        ->put("/admin/roles/{$superAdmin->id}", ['name' => 'renamed', 'permissions' => []])
        ->assertRedirect('/admin/roles');

    $superAdmin->refresh();
    expect($superAdmin->name)->toBe('super_admin')
        ->and($superAdmin->permissions()->count())->toBe($before);
});

it('updates permissions of a built-in role without renaming it', function (): void {
    $instructor = Role::findByName(BuiltInRole::Instructor->value);

    $this->actingAs(userWithRole(BuiltInRole::SuperAdmin->value))
        ->put("/admin/roles/{$instructor->id}", ['permissions' => []])
        ->assertRedirect('/admin/roles');

    expect($instructor->refresh()->permissions)->toBeEmpty()
        ->and($instructor->name)->toBe('instructor');
});

it('blocks deleting built-in roles and roles still in use', function (): void {
    $admin = userWithRole(BuiltInRole::SuperAdmin->value);
    $student = Role::findByName(BuiltInRole::Student->value);
    $custom = Role::create(['name' => 'dipakai', 'guard_name' => 'web']);
    userWithRole('dipakai');

    $this->actingAs($admin)->delete("/admin/roles/{$student->id}")->assertSessionHasErrors('role');
    $this->actingAs($admin)->delete("/admin/roles/{$custom->id}")->assertSessionHasErrors('role');

    expect(Role::whereIn('id', [$student->id, $custom->id])->count())->toBe(2);
});

it('deletes an unused custom role', function (): void {
    $custom = Role::create(['name' => 'sementara', 'guard_name' => 'web']);

    $this->actingAs(userWithRole(BuiltInRole::SuperAdmin->value))
        ->delete("/admin/roles/{$custom->id}")
        ->assertRedirect('/admin/roles');

    expect(Role::where('name', 'sementara')->exists())->toBeFalse();
});
