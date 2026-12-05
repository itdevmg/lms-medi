<?php

declare(strict_types=1);

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->withoutVite();
    $this->seed(RolePermissionSeeder::class);
});

function accountWithRole(string $role, array $attrs = []): User
{
    $user = User::factory()->create($attrs);
    $user->assignRole($role);

    return $user;
}

it('blocks an inactive account from logging in with the same message as wrong credentials', function (): void {
    $user = accountWithRole('student', ['password' => 'rahasia-123']);
    $user->forceFill(['is_active' => false])->save();

    $this->post('/login', ['email' => $user->email, 'password' => 'rahasia-123'])
        ->assertSessionHasErrors(['email' => 'Invalid email or password.']);
    $this->assertGuest();
});

it('lets an active account log in', function (): void {
    $user = accountWithRole('student', ['password' => 'rahasia-123']);

    $this->post('/login', ['email' => $user->email, 'password' => 'rahasia-123'])->assertRedirect();
    $this->assertAuthenticatedAs($user);
});

it('deactivates an account from the user form, ends its sessions and audits the change', function (): void {
    config(['session.driver' => 'database']);
    $admin = accountWithRole('super_admin');
    $target = accountWithRole('student');
    DB::table('sessions')->insert(['id' => 'abc', 'user_id' => $target->id, 'payload' => '', 'last_activity' => time()]);

    $this->actingAs($admin)->put("/admin/users/{$target->id}", [
        'name' => $target->name, 'email' => $target->email, 'role' => 'student', 'is_active' => false,
    ])->assertRedirect('/admin/users');

    expect($target->fresh()->is_active)->toBeFalse()
        ->and(DB::table('sessions')->where('user_id', $target->id)->count())->toBe(0)
        ->and(DB::table('activity_logs')->where('description', 'user.updated')->count())->toBe(1);
});

it('keeps is_active unchanged when the field is omitted', function (): void {
    $admin = accountWithRole('super_admin');
    $target = accountWithRole('student');
    $target->forceFill(['is_active' => false])->save();

    $this->actingAs($admin)->put("/admin/users/{$target->id}", [
        'name' => 'Ganti', 'email' => $target->email, 'role' => 'student',
    ])->assertRedirect();

    expect($target->fresh()->is_active)->toBeFalse();
});

it('creates an inactive account when requested', function (): void {
    $this->actingAs(accountWithRole('super_admin'))->post('/admin/users', [
        'name' => 'Nonaktif', 'email' => 'off@example.com', 'password' => 'rahasia-123', 'role' => 'student', 'is_active' => false,
    ])->assertRedirect('/admin/users');

    expect(User::where('email', 'off@example.com')->value('is_active'))->toBeFalse();
});

it('prevents deactivating yourself or the last active super admin', function (): void {
    $only = accountWithRole('super_admin');

    $this->actingAs($only)->put("/admin/users/{$only->id}", [
        'name' => $only->name, 'email' => $only->email, 'role' => 'super_admin', 'is_active' => false,
    ])->assertSessionHasErrors('user');
    expect($only->fresh()->is_active)->toBeTrue();

    // Super Admin lain yang nonaktif tidak dihitung sebagai pengganti.
    $inactiveSuper = accountWithRole('super_admin');
    $inactiveSuper->forceFill(['is_active' => false])->save();
    $this->actingAs($inactiveSuper)->delete("/admin/users/{$only->id}")->assertSessionHasErrors('user');
});

it('forbids a non-super-admin from touching a super admin through the policy', function (): void {
    $manager = accountWithRole('instructor');
    $manager->givePermissionTo(['user.view', 'user.update', 'user.delete']);
    $super = accountWithRole('super_admin');

    $this->actingAs($manager)->get("/admin/users/{$super->id}/edit")->assertForbidden();
    $this->actingAs($manager)->delete("/admin/users/{$super->id}")->assertForbidden();
});

it('shows the status in the user list', function (): void {
    $admin = accountWithRole('super_admin');
    $off = accountWithRole('student', ['name' => 'Budi Off']);
    $off->forceFill(['is_active' => false])->save();

    $this->actingAs($admin)->get('/admin/users?search=Budi')
        ->assertInertia(fn ($page) => $page->where('users.data.0.is_active', false));
});
