<?php

declare(strict_types=1);

use App\Modules\Learning\Http\Controllers\ContentViewController;
use App\Modules\Learning\Http\Controllers\ItemOrderController;
use App\Modules\Learning\Http\Controllers\LessonController;
use App\Modules\Learning\Http\Controllers\MaterialController;
use App\Modules\Learning\Http\Controllers\MaterialCreateController;
use App\Modules\Learning\Http\Controllers\MaterialDownloadController;
use App\Modules\Learning\Http\Controllers\ModuleController;
use App\Modules\Learning\Http\Controllers\OutlineController;
use Illuminate\Support\Facades\Route;

/*
 * Learning module — kerangka konten course. Izin umum lewat middleware; hak atas course tertentu
 * (pengelola/pengampu) diperiksa di controller lewat CourseContentPolicy.
 */

Route::middleware('auth')->prefix('learning')->name('learning.')->group(function (): void {
    Route::middleware('permission:learning.view')->group(function (): void {
        Route::get('courses/{course}', [OutlineController::class, 'show'])->whereNumber('course')->name('outline');
        Route::get('lessons/{id}', [ContentViewController::class, 'lesson'])->whereNumber('id')->name('lessons.show');
        Route::get('materials/{id}', [ContentViewController::class, 'material'])->whereNumber('id')->name('materials.show');
        Route::get('materials/{id}/download', MaterialDownloadController::class)->whereNumber('id')->name('materials.download');
    });

    Route::middleware('permission:learning.manage')->group(function (): void {
        Route::post('{type}/{id}/move', [ItemOrderController::class, 'move'])->whereIn('type', ['modules', 'lessons', 'materials'])->whereNumber('id')->name('items.move');
        Route::post('{type}/{id}/publish', [ItemOrderController::class, 'publish'])->whereIn('type', ['modules', 'lessons', 'materials'])->whereNumber('id')->name('items.publish');

        Route::get('courses/{course}/modules/create', [ModuleController::class, 'create'])->whereNumber('course')->name('modules.create');
        Route::post('courses/{course}/modules', [ModuleController::class, 'store'])->whereNumber('course')->name('modules.store');
        Route::get('modules/{id}/edit', [ModuleController::class, 'edit'])->whereNumber('id')->name('modules.edit');
        Route::put('modules/{id}', [ModuleController::class, 'update'])->whereNumber('id')->name('modules.update');
        Route::delete('modules/{id}', [ModuleController::class, 'destroy'])->whereNumber('id')->name('modules.destroy');

        Route::get('modules/{module}/lessons/create', [LessonController::class, 'create'])->whereNumber('module')->name('lessons.create');
        Route::post('modules/{module}/lessons', [LessonController::class, 'store'])->whereNumber('module')->name('lessons.store');
        Route::get('lessons/{id}/edit', [LessonController::class, 'edit'])->whereNumber('id')->name('lessons.edit');
        Route::put('lessons/{id}', [LessonController::class, 'update'])->whereNumber('id')->name('lessons.update');
        Route::delete('lessons/{id}', [LessonController::class, 'destroy'])->whereNumber('id')->name('lessons.destroy');

        Route::get('lessons/{lesson}/materials/create', MaterialCreateController::class)->whereNumber('lesson')->name('materials.create');
        Route::post('lessons/{lesson}/materials', [MaterialController::class, 'store'])->whereNumber('lesson')->name('materials.store');
        Route::get('materials/{id}/edit', [MaterialController::class, 'edit'])->whereNumber('id')->name('materials.edit');
        Route::put('materials/{id}', [MaterialController::class, 'update'])->whereNumber('id')->name('materials.update');
        Route::delete('materials/{id}', [MaterialController::class, 'destroy'])->whereNumber('id')->name('materials.destroy');
    });
});
