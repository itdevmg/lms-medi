<?php

declare(strict_types=1);

namespace App\Core\Crud;

use Illuminate\Support\Facades\Route;

/**
 * Mendaftarkan enam rute CRUD standar dengan middleware permission `{permission}.{view|create|update|delete}`.
 * Dipanggil dari Routes/web.php modul, di dalam grup `auth`.
 */
final class CrudRoutes
{
    /**
     * @param  class-string<CrudController>  $controller
     */
    public static function register(string $uri, string $controller, string $permission, string $name): void
    {
        Route::get($uri, [$controller, 'index'])->middleware("permission:{$permission}.view")->name("{$name}.index");
        Route::get("{$uri}/create", [$controller, 'create'])->middleware("permission:{$permission}.create")->name("{$name}.create");
        Route::post($uri, [$controller, 'store'])->middleware("permission:{$permission}.create")->name("{$name}.store");
        Route::get("{$uri}/{id}/edit", [$controller, 'edit'])->whereNumber('id')->middleware("permission:{$permission}.update")->name("{$name}.edit");
        Route::put("{$uri}/{id}", [$controller, 'update'])->whereNumber('id')->middleware("permission:{$permission}.update")->name("{$name}.update");
        Route::delete("{$uri}/{id}", [$controller, 'destroy'])->whereNumber('id')->middleware("permission:{$permission}.delete")->name("{$name}.destroy");
    }
}
