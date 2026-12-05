<?php

declare(strict_types=1);

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

beforeEach(function (): void {
    $this->withoutVite();
    $this->seed(RolePermissionSeeder::class);
});

it('renders the forgot and reset password pages for guests', function (): void {
    $this->get('/forgot-password')->assertOk();
    $this->get('/reset-password/abc?email=a@b.com')->assertOk();
});

it('sends a reset link to an active account', function (): void {
    Notification::fake();
    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => strtoupper($user->email)])->assertSessionHas('status');

    Notification::assertSentTo($user, ResetPassword::class);
});

it('answers identically for unknown, inactive and deleted accounts (no enumeration)', function (): void {
    Notification::fake();
    $inactive = User::factory()->create();
    $inactive->forceFill(['is_active' => false])->save();
    $deleted = User::factory()->create();
    $deleted->delete();

    foreach (['ghost@example.com', $inactive->email, $deleted->email] as $email) {
        $this->post('/forgot-password', ['email' => $email])
            ->assertSessionHas('status')
            ->assertSessionHasNoErrors();
    }

    Notification::assertNothingSent();
});

it('resets the password once, clears the temporary flag and kills other sessions', function (): void {
    config(['session.driver' => 'database']);
    $user = User::factory()->create(['password' => 'lama-12345']);
    $user->forceFill(['must_change_password' => true])->save();
    DB::table('sessions')->insert(['id' => 'old', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
    $token = Password::createToken($user);
    $payload = ['token' => $token, 'email' => $user->email, 'password' => 'baru-67890', 'password_confirmation' => 'baru-67890'];

    $this->post('/reset-password', $payload)->assertRedirect('/login')->assertSessionHas('status');

    $user->refresh();
    expect(Hash::check('baru-67890', $user->password))->toBeTrue()
        ->and($user->must_change_password)->toBeFalse()
        ->and(DB::table('sessions')->where('user_id', $user->id)->count())->toBe(0)
        ->and(DB::table('activity_logs')->where('description', 'user.password_reset')->count())->toBe(1)
        ->and(DB::table('activity_logs')->whereNotNull('properties')->pluck('properties')->join(''))->not->toContain('baru-67890');

    // Token sekali pakai.
    $this->post('/reset-password', $payload)->assertSessionHasErrors('email');
});

it('rejects an expired token', function (): void {
    $user = User::factory()->create(['password' => 'lama-12345']);
    $token = Password::createToken($user);

    $this->travel(config('auth.passwords.users.expire') + 1)->minutes();

    $this->post('/reset-password', ['token' => $token, 'email' => $user->email, 'password' => 'baru-67890', 'password_confirmation' => 'baru-67890'])
        ->assertSessionHasErrors('email');
    expect(Hash::check('lama-12345', $user->fresh()->password))->toBeTrue();
});

it('rejects a wrong token, a mismatched confirmation and an inactive account', function (): void {
    $user = User::factory()->create(['password' => 'lama-12345']);
    $token = Password::createToken($user);
    $base = ['token' => $token, 'email' => $user->email, 'password' => 'baru-67890', 'password_confirmation' => 'baru-67890'];

    $this->post('/reset-password', ['token' => 'salah'] + $base)->assertSessionHasErrors('email');
    $this->post('/reset-password', ['password_confirmation' => 'beda'] + $base)->assertSessionHasErrors('password');

    $user->forceFill(['is_active' => false])->save();
    $this->post('/reset-password', $base)->assertSessionHasErrors('email');
    expect(Hash::check('lama-12345', $user->fresh()->password))->toBeTrue();
});

it('does not expose the forgot password page to a signed-in user', function (): void {
    $this->actingAs(User::factory()->create())->get('/forgot-password')->assertRedirect();
});
