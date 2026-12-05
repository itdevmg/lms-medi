<?php

declare(strict_types=1);

namespace App\Modules\Auth\Http\Controllers;

use App\Core\Module\ModuleRegistry;
use App\Http\Controllers\Controller;
use App\Modules\Auth\Http\Requests\LoginRequest;
use App\Modules\Auth\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $authService,
    ) {}

    public function create(Request $request): Response
    {
        return Inertia::render('Auth/Login', [
            'initialLockout' => $this->authService->getLockoutSeconds($request),
            'status' => session('status'),
        ]);
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $this->authService->login(
            request: $request,
            credentials: [
                'email' => $request->string('email')->trim()->lower()->value(),
                'password' => $request->string('password')->value(),
            ],
        );

        $user = $request->user();
        if ($user !== null && ! $user->can('dashboard.view')) {
            /** @var ModuleRegistry $registry */
            $registry = app(ModuleRegistry::class);
            $firstAccessible = $registry->enabled()
                ->sortBy(fn ($module) => $module->order())
                ->first(fn ($module) => $module->navigation() !== null && (! array_key_exists('view', $module->abilities()) || $user->can($module->permission('view'))));

            if ($firstAccessible !== null && $firstAccessible->navigation() !== null) {
                return redirect()->intended($firstAccessible->navigation());
            }
        }

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->authService->logout($request);

        return to_route('login');
    }
}
