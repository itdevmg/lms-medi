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

function makeUser(string $role, array $attrs = []): User
{
    $user = User::factory()->create($attrs);
    $user->assignRole($role);

    return $user;
}

/** Pengguna non-super dengan hak user.* penuh (role instructor ditambah izin). */
function hcManager(): User
{
    $user = makeUser(BuiltInRole::Instructor->value);
    $user->givePermissionTo(['user.view', 'user.create', 'user.update', 'user.delete']);

    return $user;
}

function payload(array $over = []): array
{
    return array_merge([
        'name' => 'Budi',
        'email' => 'Budi@Example.com',
        'password' => 'rahasia-123',
        'role' => 'student',
    ], $over);
}

it('forbids users without user.* permissions', function (): void {
    $this->actingAs(makeUser(BuiltInRole::Student->value))->get('/admin/users')->assertForbidden();
    $this->actingAs(makeUser(BuiltInRole::Student->value))->post('/admin/users', payload())->assertForbidden();
});

it('creates a user with hashed password, normalized email, role and audit log', function (): void {
    $admin = makeUser(BuiltInRole::SuperAdmin->value);

    $this->actingAs($admin)->post('/admin/users', payload())->assertRedirect('/admin/users');

    $user = User::where('email', 'budi@example.com')->firstOrFail();
    expect($user->password)->not->toBe('rahasia-123')
        ->and(Hash::check('rahasia-123', $user->password))->toBeTrue()
        ->and($user->hasRole('student'))->toBeTrue();

    $log = DB::table('activity_logs')->where('description', 'user.created')->first();
    expect($log->subject_id)->toBe($user->id)
        ->and($log->causer_id)->toBe($admin->id)
        ->and($log->properties)->not->toContain('rahasia');
});

it('rejects duplicate email and unknown role', function (): void {
    makeUser('student', ['email' => 'budi@example.com']);

    $this->actingAs(makeUser(BuiltInRole::SuperAdmin->value))
        ->post('/admin/users', payload(['role' => 'ghost']))
        ->assertSessionHasErrors(['email', 'role']);
});

it('stops non-super-admin from granting or touching super admin', function (): void {
    $hc = hcManager();
    $super = makeUser(BuiltInRole::SuperAdmin->value);

    $this->actingAs($hc)->get("/admin/users/{$super->id}/edit")->assertForbidden();
    $this->actingAs($hc)->put("/admin/users/{$super->id}", payload(['email' => $super->email, 'role' => 'super_admin']))
        ->assertForbidden();

    $this->actingAs($hc)->delete("/admin/users/{$super->id}")->assertForbidden();
    expect($super->fresh())->not->toBeNull();
});

it('hides the super admin role from non-super-admin role options', function (): void {
    $this->actingAs(hcManager())->get('/admin/users')
        ->assertInertia(fn ($page) => $page->where('roles', fn ($roles) => collect($roles)->doesntContain('value', 'super_admin')));
});

it('blocks non-super-admin from creating a super admin account', function (): void {
    $this->actingAs(hcManager())->post('/admin/users', payload(['role' => 'super_admin']))->assertSessionHasErrors('role');
    expect(User::where('email', 'budi@example.com')->exists())->toBeFalse();
});

it('renders the create form for users with user.create', function (): void {
    $this->actingAs(makeUser(BuiltInRole::SuperAdmin->value))->get('/admin/users/create')->assertOk();
});

it('keeps password when left blank and logs password change without its value', function (): void {
    $admin = makeUser(BuiltInRole::SuperAdmin->value);
    $target = makeUser('student', ['password' => 'lama-12345']);
    $base = ['name' => 'Baru', 'email' => $target->email, 'role' => 'student'];

    $this->actingAs($admin)->put("/admin/users/{$target->id}", $base + ['password' => ''])->assertRedirect();
    expect(Hash::check('lama-12345', $target->fresh()->password))->toBeTrue();

    $this->actingAs($admin)->put("/admin/users/{$target->id}", $base + ['password' => 'baru-67890'])->assertRedirect();
    expect(Hash::check('baru-67890', $target->fresh()->password))->toBeTrue()
        ->and(DB::table('activity_logs')->where('description', 'user.password_changed')->count())->toBe(1)
        ->and(DB::table('activity_logs')->whereNotNull('properties')->get()->pluck('properties')->join(''))->not->toContain('baru-67890');
});

it('terminates sessions when password or role changes', function (): void {
    config(['session.driver' => 'database']);
    $admin = makeUser(BuiltInRole::SuperAdmin->value);
    $target = makeUser('student');
    $row = ['id' => 'abc', 'user_id' => $target->id, 'payload' => '', 'last_activity' => time()];
    DB::table('sessions')->insert($row);

    $this->actingAs($admin)->put("/admin/users/{$target->id}", [
        'name' => $target->name, 'email' => $target->email, 'role' => 'instructor', 'password' => '',
    ])->assertRedirect();

    expect(DB::table('sessions')->where('user_id', $target->id)->count())->toBe(0)
        ->and($target->fresh()->hasRole('instructor'))->toBeTrue();
});

it('soft deletes a user, kills sessions and blocks login', function (): void {
    config(['session.driver' => 'database']);
    $admin = makeUser(BuiltInRole::SuperAdmin->value);
    $target = makeUser('student', ['password' => 'rahasia-123']);
    DB::table('sessions')->insert(['id' => 'xyz', 'user_id' => $target->id, 'payload' => '', 'last_activity' => time()]);

    $this->actingAs($admin)->delete("/admin/users/{$target->id}")->assertRedirect('/admin/users');

    expect(User::withTrashed()->find($target->id)->trashed())->toBeTrue()
        ->and(DB::table('sessions')->where('user_id', $target->id)->count())->toBe(0)
        ->and(Auth::validate(['email' => $target->email, 'password' => 'rahasia-123']))->toBeFalse();
});

it('prevents deleting yourself and demoting or deleting the last super admin', function (): void {
    $only = makeUser(BuiltInRole::SuperAdmin->value);

    $this->actingAs($only)->delete("/admin/users/{$only->id}")->assertSessionHasErrors('user');

    $this->actingAs($only)->put("/admin/users/{$only->id}", [
        'name' => $only->name, 'email' => $only->email, 'role' => 'student', 'password' => '',
    ])->assertSessionHasErrors('user');

    expect($only->fresh()->hasRole('super_admin'))->toBeTrue();

    // Dengan Super Admin kedua, penghapusan oleh yang lain diperbolehkan.
    $second = makeUser(BuiltInRole::SuperAdmin->value);
    $this->actingAs($second)->delete("/admin/users/{$only->id}")->assertRedirect('/admin/users');
});

it('filters the list by role and search', function (): void {
    makeUser('instructor', ['name' => 'Mira Instructor']);
    makeUser('student', ['name' => 'Eko Student']);

    $this->actingAs(makeUser(BuiltInRole::SuperAdmin->value))
        ->get('/admin/users?role=instructor&search=Mira')
        ->assertInertia(fn ($page) => $page->has('users.data', 1)->where('users.data.0.name', 'Mira Instructor'));
});
