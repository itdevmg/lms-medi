<?php

declare(strict_types=1);

use App\Modules\Profile\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

/*
 * Profile module — hanya data milik pengguna yang sedang login (tanpa {id} di rute, sehingga tidak ada IDOR).
 */

Route::middleware('auth')->prefix('profile')->name('profile.')->group(function (): void {
    Route::get('/', [ProfileController::class, 'edit'])->name('edit');
    Route::put('/', [ProfileController::class, 'update'])->middleware('throttle:10,1')->name('update');
});
