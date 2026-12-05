<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Role\Enums\BuiltInRole;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->withoutVite();
    $this->seed(RolePermissionSeeder::class);
});

function tempUser(array $attrs = []): User
{
    $user = User::factory()->create(array_merge(['password' => 'sementara-1', 'must_change_password' => true], $attrs));
    $user->assignRole(BuiltInRole::Student->value);

    return $user;
}

it('marks users created by an admin as must-change', function (): void {
    $admin = User::factory()->create();
    $admin->assignRole(BuiltInRole::SuperAdmin->value);

    $this->actingAs($admin)->post('/admin/users', [
        'name' => 'Baru', 'email' => 'baru@example.com', 'password' => 'sementara-1', 'role' => 'student',
    ])->assertRedirect('/admin/users');

    expect(User::where('email', 'baru@example.com')->value('must_change_password'))->toBeTrue();
});

it('redirects a must-change user from every page to the change form', function (): void {
    $this->actingAs(tempUser());

    $this->get('/dashboard')->assertRedirect('/password/change');
    $this->get('/admin/users')->assertRedirect('/password/change');
    $this->get('/password/change')->assertOk();
});

it('lets a must-change user log out', function (): void {
    $this->actingAs(tempUser())->post('/logout')->assertRedirect('/login');
    $this->assertGuest();
});

it('does not redirect normal users', function (): void {
    $this->actingAs(tempUser(['must_change_password' => false]))->get('/dashboard')->assertOk();
});

it('validates current password, confirmation and difference', function (array $input, string $field): void {
    $this->actingAs(tempUser())->put('/password/change', $input)->assertSessionHasErrors($field);
})->with([
    'wrong current' => [['current_password' => 'salah', 'password' => 'baru-12345', 'password_confirmation' => 'baru-12345'], 'current_password'],
    'not confirmed' => [['current_password' => 'sementara-1', 'password' => 'baru-12345', 'password_confirmation' => 'beda'], 'password'],
    'same as current' => [['current_password' => 'sementara-1', 'password' => 'sementara-1', 'password_confirmation' => 'sementara-1'], 'password'],
]);

it('changes the password, clears the flag, keeps this session and drops others', function (): void {
    config(['session.driver' => 'database']);
    $user = tempUser();
    DB::table('sessions')->insert(['id' => 'other-device', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);

    $this->actingAs($user)->put('/password/change', [
        'current_password' => 'sementara-1', 'password' => 'baru-12345', 'password_confirmation' => 'baru-12345',
    ])->assertRedirect('/dashboard');

    $user->refresh();
    expect($user->must_change_password)->toBeFalse()
        ->and(Hash::check('baru-12345', $user->password))->toBeTrue()
        ->and(DB::table('sessions')->where('id', 'other-device')->exists())->toBeFalse()
        ->and(DB::table('activity_logs')->where('description', 'user.password_changed')->where('causer_id', $user->id)->exists())->toBeTrue();

    $this->get('/dashboard')->assertOk();
});

it('forces change again after an admin resets the password, but not on self-reset', function (): void {
    $admin = User::factory()->create();
    $admin->assignRole(BuiltInRole::SuperAdmin->value);
    $target = tempUser(['must_change_password' => false]);

    $this->actingAs($admin)->put("/admin/users/{$target->id}", [
        'name' => $target->name, 'email' => $target->email, 'role' => 'student', 'password' => 'reset-12345',
    ])->assertRedirect();
    expect($target->fresh()->must_change_password)->toBeTrue();

    $this->actingAs($admin)->put("/admin/users/{$admin->id}", [
        'name' => $admin->name, 'email' => $admin->email, 'role' => 'super_admin', 'password' => 'milik-sendiri-1',
    ])->assertRedirect();
    expect($admin->fresh()->must_change_password)->toBeFalse();
});
