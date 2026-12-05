<?php

declare(strict_types=1);

use App\Modules\Teaching\Http\Controllers\TeachingController;
use Illuminate\Support\Facades\Route;

/*
 * Teaching module — class yang diampu instructor. Batas kepemilikan ditegakkan di query (index) dan Policy (show).
 */

Route::middleware(['auth', 'permission:teaching.view'])->prefix('teaching')->name('teaching.')->group(function (): void {
    Route::get('classes', [TeachingController::class, 'index'])->name('index');
    Route::get('classes/{id}', [TeachingController::class, 'show'])->whereNumber('id')->name('show');
});
