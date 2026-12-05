<?php

declare(strict_types=1);

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->withoutVite();
    $this->seed(RolePermissionSeeder::class);
});

function studentUser(array $attrs = []): User
{
    $user = User::factory()->create($attrs);
    $user->assignRole('student');

    return $user;
}

it('redirects guests to login', function (): void {
    $this->get('/profile')->assertRedirect('/login');
    $this->put('/profile', ['name' => 'X'])->assertRedirect('/login');
});

it('shows only the signed-in user data', function (): void {
    $me = studentUser(['name' => 'Saya']);
    studentUser(['name' => 'Orang Lain']);

    $this->actingAs($me)->get('/profile')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Profile/Edit')
            ->where('profile.name', 'Saya')
            ->where('profile.email', $me->email)
            ->where('profile.role', 'student'));
});

it('updates only the name of the signed-in user and records an audit entry', function (): void {
    $me = studentUser(['name' => 'Lama']);
    $other = studentUser(['name' => 'Orang Lain']);

    // id/email/role yang disusupkan harus diabaikan; target selalu pengguna login.
    $this->actingAs($me)->put('/profile', [
        'name' => '  Baru  ', 'id' => $other->id, 'email' => 'hack@example.com', 'role' => 'super_admin',
    ])->assertRedirect();

    $me->refresh();
    expect($me->name)->toBe('Baru')
        ->and($me->email)->not->toBe('hack@example.com')
        ->and($me->hasRole('student'))->toBeTrue()
        ->and($other->fresh()->name)->toBe('Orang Lain')
        ->and(DB::table('activity_logs')->where('description', 'user.profile_updated')->count())->toBe(1);
});

it('validates the name', function (): void {
    $this->actingAs(studentUser())->put('/profile', ['name' => ''])->assertSessionHasErrors('name');
});

it('does not let a user open another user edit page', function (): void {
    $other = studentUser();

    $this->actingAs(studentUser())->get("/admin/users/{$other->id}/edit")->assertForbidden();
    $this->actingAs(studentUser())->put("/admin/users/{$other->id}", ['name' => 'X', 'email' => 'x@example.com', 'role' => 'student'])->assertForbidden();
});
