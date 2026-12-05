<?php

declare(strict_types=1);

namespace App\Core\Module;

use App\Core\Console\BackupDatabaseCommand;
use App\Core\Console\ListModulesCommand;
use App\Core\Console\MakeModuleCommand;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use SplFileInfo;
use Symfony\Component\Finder\Finder;

final class ModuleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ModuleRegistry::class, function (): ModuleRegistry {
            $registry = new ModuleRegistry;

            foreach ($this->discover() as $module) {
                $registry->register($module);
            }

            return $registry;
        });
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                MakeModuleCommand::class,
                ListModulesCommand::class,
                BackupDatabaseCommand::class,
            ]);

            // Auto-discovery console commands dari app/Modules/*/Console/*Command.php
            $this->commands($this->discoverCommands());
        }

        $registry = $this->app->make(ModuleRegistry::class);

        foreach ($registry->enabled() as $module) {
            $this->bootModule($module);
        }
    }

    /**
     * Menemukan dan menginstansiasi setiap Module.php di bawah app/Modules.
     *
     * @return list<Module>
     */
    private function discover(): array
    {
        $path = app_path('Modules');

        if (! is_dir($path)) {
            return [];
        }

        $modules = [];

        $files = Finder::create()
            ->files()
            ->in($path)
            ->depth(1)
            ->name('Module.php');

        foreach ($files as $file) {
            $class = $this->classFromPath($file);

            if (is_subclass_of($class, Module::class)) {
                $modules[] = new $class;
            }
        }

        return $modules;
    }

    /**
     * Mendaftarkan routes dan migrations milik satu modul.
     */
    private function bootModule(Module $module): void
    {
        $directory = $this->directoryFor($module);

        $this->loadRoutes($directory);

        foreach ($module->policies() as $model => $policy) {
            Gate::policy($model, $policy);
        }

        foreach ($module->listeners() as $event => $listeners) {
            foreach ($listeners as $listener) {
                Event::listen($event, $listener);
            }
        }

        // Auto-load Migrations modul jika foldernya ada
        $migrations = $directory.'/Database/Migrations';
        if (is_dir($migrations)) {
            $this->loadMigrationsFrom($migrations);
        }
    }

    /**
     * Muat file routes di dalam modul.
     */
    private function loadRoutes(string $directory): void
    {
        $web = $directory.'/Routes/web.php';
        if (is_file($web)) {
            Route::middleware(['web'])->group($web);
        }

        $guest = $directory.'/Routes/guest.php';
        if (is_file($guest)) {
            Route::middleware(['web'])->group($guest);
        }

        $api = $directory.'/Routes/api.php';
        if (is_file($api)) {
            Route::middleware('api')->prefix('api')->group($api);
        }
    }

    /**
     * Temukan semua artisan command milik modul di app/Modules/{Name}/Console.
     *
     * @return list<class-string>
     */
    private function discoverCommands(): array
    {
        $path = app_path('Modules');

        if (! is_dir($path)) {
            return [];
        }

        $commands = [];

        $files = Finder::create()
            ->files()
            ->in($path)
            ->path('/Console\//')
            ->name('*Command.php');

        foreach ($files as $file) {
            $class = $this->classFromPath($file);

            if (is_subclass_of($class, Command::class)
                && ! (new \ReflectionClass($class))->isAbstract()) {
                $commands[] = $class;
            }
        }

        return $commands;
    }

    private function classFromPath(SplFileInfo $file): string
    {
        $relative = str_replace(
            [app_path().DIRECTORY_SEPARATOR, '.php'],
            '',
            $file->getRealPath(),
        );

        /** @var class-string */
        return 'App\\'.str_replace(DIRECTORY_SEPARATOR, '\\', $relative);
    }

    private function directoryFor(Module $module): string
    {
        $reflection = new \ReflectionClass($module);

        return dirname((string) $reflection->getFileName());
    }
}
