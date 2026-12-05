<?php

declare(strict_types=1);

use App\Modules\Role\Http\Controllers\RoleController;
use Illuminate\Support\Facades\Route;

/*
 * Role module — Authenticated Web Routes
 */

Route::middleware('auth')->prefix('admin/roles')->name('admin.roles.')->group(function (): void {
    Route::get('/', [RoleController::class, 'index'])->middleware('permission:role.view')->name('index');
    Route::get('/create', [RoleController::class, 'create'])->middleware('permission:role.create')->name('create');
    Route::post('/', [RoleController::class, 'store'])->middleware('permission:role.create')->name('store');
    Route::get('/{role}/edit', [RoleController::class, 'edit'])->middleware('permission:role.update')->name('edit');
    Route::put('/{role}', [RoleController::class, 'update'])->middleware('permission:role.update')->name('update');
    Route::delete('/{role}', [RoleController::class, 'destroy'])->middleware('permission:role.delete')->name('destroy');
});
