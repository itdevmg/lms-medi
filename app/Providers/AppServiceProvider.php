<?php

declare(strict_types=1);

namespace App\Providers;

use App\Core\Scope\ScopeContext;
use App\Models\User;
use App\Modules\Role\Enums\BuiltInRole;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(ScopeContext::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureRateLimits();

        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        // Super Admin melewati seluruh pengecekan permission.
        Gate::before(fn (?User $user): ?bool => $user?->hasRole(BuiltInRole::SuperAdmin->value) ? true : null);
    }

    /**
     * Pembatasan per AKUN (bukan hanya IP): cabang berbagi IP publik/NAT, sehingga batas per IP dibuat longgar dan
     * pembatas ketat dipasang pada pasangan (email + IP).
     */
    protected function configureRateLimits(): void
    {
        RateLimiter::for('login', fn (Request $request): Limit => Limit::perMinute(100)->by('login-ip|'.$request->ip()));

        RateLimiter::for('account-recovery', fn (Request $request): array => [
            Limit::perMinute(5)->by('recovery|'.strtolower((string) $request->input('email')).'|'.$request->ip()),
            Limit::perMinute(60)->by('recovery-ip|'.$request->ip()),
        ]);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Model::preventLazyLoading(! app()->isProduction());

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
