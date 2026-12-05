<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Core\Module\Module;
use App\Core\Module\ModuleRegistry;
use App\Modules\Role\Enums\BuiltInRole;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        /** @var ModuleRegistry $registry */
        $registry = app(ModuleRegistry::class);
        $user = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user,
                'permissions' => match (true) {
                    $user === null => [],
                    $user->hasRole(BuiltInRole::SuperAdmin->value) => $registry->permissions(),
                    default => $user->getAllPermissions()->pluck('name')->values()->all(),
                },
            ],
            'flash' => [
                'success' => fn (): ?string => $request->session()->get('success'),
                'error' => fn (): ?string => $request->session()->get('error'),
                'warning' => fn (): ?string => $request->session()->get('warning'),
                'info' => fn (): ?string => $request->session()->get('info'),
                'delete' => fn (): ?string => $request->session()->get('delete'),
                'timestamp' => fn (): ?int => ($request->session()->has('success')
                    || $request->session()->has('error')
                    || $request->session()->has('warning')
                    || $request->session()->has('info')
                    || $request->session()->has('delete'))
                    ? (int) (microtime(true) * 1000)
                    : null,
            ],
            'navigation' => $registry->enabled()
                ->filter(function (Module $module) use ($user): bool {
                    if ($module->navigation() === null) {
                        return false;
                    }

                    return ! array_key_exists('view', $module->abilities())
                        || $user?->can($module->permission('view')) === true;
                })
                ->sortBy(fn (Module $module): int => $module->order())
                ->map(fn (Module $module): array => [
                    'key' => $module->key(),
                    'title' => $module->name(),
                    'url' => $module->navigation(),
                    'group' => $module->group(),
                ])
                ->values()
                ->all(),
        ];
    }
}
