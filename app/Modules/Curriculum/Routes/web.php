<?php

declare(strict_types=1);

use App\Modules\Curriculum\Http\Controllers\CurriculumController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('admin')->group(function (): void {
    Route::get('curriculum', [CurriculumController::class, 'index'])->middleware('permission:curriculum.view')->name('admin.curriculum.index');
    Route::get('curriculum/create', [CurriculumController::class, 'create'])->middleware('permission:curriculum.create')->name('admin.curriculum.create');
    Route::post('curriculum', [CurriculumController::class, 'store'])->middleware('permission:curriculum.create')->name('admin.curriculum.store');
    Route::delete('curriculum/{id}', [CurriculumController::class, 'destroy'])->whereNumber('id')->middleware('permission:curriculum.delete')->name('admin.curriculum.destroy');
});
