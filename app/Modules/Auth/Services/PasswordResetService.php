<?php

declare(strict_types=1);

namespace App\Modules\Auth\Services;

use App\Models\User;
use App\Modules\Audit\Services\ActivityLogger;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Lupa & reset password lewat password broker Laravel: token sekali pakai, kedaluwarsa sesuai
 * config('auth.passwords.users.expire'), hanya untuk akun aktif yang belum dihapus.
 */
final class PasswordResetService
{
    public function __construct(
        private readonly ActivityLogger $audit,
    ) {}

    /**
     * Hasil pengiriman sengaja tidak dikembalikan: respons harus sama baik email terdaftar atau tidak
     * (mencegah enumerasi akun).
     */
    public function sendResetLink(string $email): void
    {
        Password::sendResetLink(['email' => $email, 'is_active' => true]);
    }

    /**
     * @param  array{email: string, token: string, password: string}  $data
     */
    public function reset(array $data): void
    {
        $status = Password::reset(
            ['email' => $data['email'], 'token' => $data['token'], 'password' => $data['password'], 'is_active' => true],
            fn (User $user, string $password) => $this->applyNewPassword($user, $password),
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => 'Tautan reset tidak valid atau sudah kedaluwarsa.']);
        }
    }

    private function applyNewPassword(User $user, string $password): void
    {
        DB::transaction(function () use ($user, $password): void {
            $user->forceFill([
                'password' => $password,
                'must_change_password' => false,
                'remember_token' => Str::random(60),
            ])->save();

            // Semua sesi lama mati: pemilik sah baru saja menguasai ulang akunnya.
            if (config('session.driver') === 'database') {
                DB::table(config('session.table', 'sessions'))->where('user_id', $user->getKey())->delete();
            }

            $this->audit->log('user', 'user.password_reset', $user, ['self' => true], $user);
        });

        event(new PasswordReset($user));
    }
}
