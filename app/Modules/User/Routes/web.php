<?php

declare(strict_types=1);

use App\Modules\User\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
 * User module — Authenticated Web Routes
 */

Route::middleware('auth')->prefix('admin/users')->name('admin.users.')->group(function (): void {
    Route::get('/', [UserController::class, 'index'])->middleware('permission:user.view')->name('index');
    Route::get('/create', [UserController::class, 'create'])->middleware('permission:user.create')->name('create');
    Route::post('/', [UserController::class, 'store'])->middleware('permission:user.create')->name('store');
    Route::get('/{user}/edit', [UserController::class, 'edit'])->middleware('permission:user.update')->name('edit');
    Route::put('/{user}', [UserController::class, 'update'])->middleware('permission:user.update')->name('update');
    Route::delete('/{user}', [UserController::class, 'destroy'])->middleware('permission:user.delete')->name('destroy');
});
