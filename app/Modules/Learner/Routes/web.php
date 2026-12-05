<?php

declare(strict_types=1);

use App\Modules\Learner\Http\Controllers\CoursePlayerController;
use App\Modules\Learner\Http\Controllers\MyCourseController;
use Illuminate\Support\Facades\Route;

/*
 * Learner module — halaman peserta (mobile-first). Semua data dibatasi ke pengguna login di service.
 */

Route::middleware(['auth', 'permission:learner.view'])->prefix('my')->name('learner.')->group(function (): void {
    Route::get('courses', [MyCourseController::class, 'index'])->name('index');
    Route::get('classes/{class}', [CoursePlayerController::class, 'show'])->whereNumber('class')->name('player');
    Route::post('classes/{class}/materials/{material}/complete', [CoursePlayerController::class, 'complete'])->whereNumber(['class', 'material'])->name('player.complete');
});
