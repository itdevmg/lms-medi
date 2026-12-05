<?php

use App\Http\Middleware\EnsurePasswordChanged;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Support\Env;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Di belakang Cloudflare + load balancer: percayai header proxy agar IP klien, skema https, dan cookie aman benar.
        // TRUSTED_PROXIES: '*' (semua) atau daftar IP dipisah koma; kosong = tidak ada proxy tepercaya.
        $proxies = Env::get('TRUSTED_PROXIES');
        $middleware->trustProxies(at: $proxies === null || $proxies === '' ? null : ($proxies === '*' ? '*' : explode(',', (string) $proxies)));

        $middleware->web(append: [
            SecurityHeaders::class,
            EnsurePasswordChanged::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            $retryAfter = $e->getHeaders()['Retry-After'] ?? 60;
            // Permintaan JSON (fetch dari halaman) butuh jawaban 429 yang bisa dibaca, bukan pengalihan ke halaman login.
            if ($request->expectsJson() && ! $request->is('login')) {
                return response()->json(['message' => "Terlalu banyak permintaan. Coba lagi dalam {$retryAfter} detik."], 429, $e->getHeaders());
            }

            $message = "Too many login attempts. Please try again in {$retryAfter} seconds.";

            if ($request->hasSession()) {
                return back()->withErrors(['email' => $message]);
            }
        });

        $exceptions->render(function (PostTooLargeException $e, Request $request) {
            $maxPostSize = ini_get('post_max_size');
            $message = "Total uploaded file size is too large (exceeds server limit of {$maxPostSize}). Please compress or reduce image size.";

            if ($request->hasSession()) {
                return back()->withErrors(['file' => $message]);
            }
        });
    })->create();
