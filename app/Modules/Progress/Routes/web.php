<?php

declare(strict_types=1);

use App\Modules\Progress\Http\Controllers\ProgressController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'permission:progress.view'])->prefix('admin/progress')->name('admin.progress.')->group(function (): void {
    Route::get('/', [ProgressController::class, 'index'])->name('index');
    Route::get('{class}', [ProgressController::class, 'show'])->whereNumber('class')->name('show');
});
