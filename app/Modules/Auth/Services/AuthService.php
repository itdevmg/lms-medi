<?php

declare(strict_types=1);

namespace App\Modules\Auth\Services;

use App\Models\User;
use App\Modules\Audit\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class AuthService
{
    public function __construct(
        private readonly ActivityLogger $audit,
    ) {}

    /** Per pasangan (email + IP): 5 gagal / 60 dtk. */
    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 60;

    /** Per AKUN (email, dari IP mana pun): 15 gagal / 15 menit — menahan serangan terdistribusi tanpa mengunci satu cabang. */
    private const ACCOUNT_MAX_ATTEMPTS = 15;

    private const ACCOUNT_DECAY_SECONDS = 900;

    /** Per IP: longgar (cabang berbagi IP/NAT); hanya memutus lonjakan abnormal. */
    private const IP_MAX_ATTEMPTS = 100;

    /**
     * @param  array{email: string, password: string}  $credentials
     */
    public function login(Request $request, array $credentials): void
    {
        $throttleKey = $this->throttleKey($request, $credentials['email']);
        $ipKey = $this->ipKey($request);
        $accountKey = $this->accountKey($credentials['email']);

        if ($this->isLockedOut($throttleKey, $ipKey, $accountKey)) {
            $seconds = $this->maxAvailableIn($throttleKey, $ipKey, $accountKey);

            throw ValidationException::withMessages([
                'email' => "Too many login attempts. Please try again in {$seconds} seconds.",
            ]);
        }

        // Akun soft-deleted atau nonaktif tidak ditemukan oleh provider, jadi tidak bisa login; pesan error sengaja sama dengan kredensial salah.
        if (! Auth::attempt($credentials + ['is_active' => true])) {
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);
            RateLimiter::hit($ipKey, self::DECAY_SECONDS);
            RateLimiter::hit($accountKey, self::ACCOUNT_DECAY_SECONDS);

            if ($this->isLockedOut($throttleKey, $ipKey, $accountKey)) {
                $seconds = $this->maxAvailableIn($throttleKey, $ipKey, $accountKey);

                throw ValidationException::withMessages([
                    'email' => "Too many login attempts. Please try again in {$seconds} seconds.",
                ]);
            }

            throw ValidationException::withMessages([
                'email' => 'Invalid email or password.',
            ]);
        }

        RateLimiter::clear($throttleKey);
        RateLimiter::clear($accountKey);

        $request->session()->regenerate();
    }

    /**
     * Ganti password sendiri: cabut penanda wajib-ganti, akhiri sesi di perangkat lain.
     */
    public function changePassword(User $user, Request $request, string $newPassword): void
    {
        DB::transaction(function () use ($user, $newPassword): void {
            $user->forceFill(['password' => $newPassword, 'must_change_password' => false])->save();

            $this->audit->log('user', 'user.password_changed', $user, ['self' => true], $user);
        });

        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->getKey())
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }

        $request->session()->regenerate();
    }

    public function getLockoutSeconds(Request $request): ?int
    {
        $ipKey = $this->ipKey($request);

        if (RateLimiter::tooManyAttempts($ipKey, self::IP_MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($ipKey);

            return $seconds > 0 ? $seconds : null;
        }

        return null;
    }

    public function logout(Request $request): void
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    private function ipKey(Request $request): string
    {
        return 'login_ip|'.$request->ip();
    }

    private function throttleKey(Request $request, string $email): string
    {
        return Str::transliterate(Str::lower($email).'|'.$request->ip());
    }

    private function accountKey(string $email): string
    {
        return 'login_account|'.Str::transliterate(Str::lower($email));
    }

    /**
     * @phpstan-impure
     */
    private function isLockedOut(string $throttleKey, string $ipKey, string $accountKey): bool
    {
        return RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)
            || RateLimiter::tooManyAttempts($accountKey, self::ACCOUNT_MAX_ATTEMPTS)
            || RateLimiter::tooManyAttempts($ipKey, self::IP_MAX_ATTEMPTS);
    }

    private function maxAvailableIn(string $throttleKey, string $ipKey, string $accountKey): int
    {
        return max(
            RateLimiter::availableIn($throttleKey),
            RateLimiter::availableIn($accountKey),
            RateLimiter::availableIn($ipKey),
        );
    }
}
