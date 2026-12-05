<?php

declare(strict_types=1);

use App\Core\Crud\CrudRoutes;
use App\Modules\Academic\Http\Controllers\AcademicYearController;
use App\Modules\Academic\Http\Controllers\SemesterController;
use Illuminate\Support\Facades\Route;

/*
 * Academic module — Authenticated Web Routes
 */

Route::middleware('auth')->prefix('admin/academic')->group(function (): void {
    CrudRoutes::register('years', AcademicYearController::class, 'academic', 'admin.academic.years');
    Route::post('years/{id}/activate', [AcademicYearController::class, 'activate'])->whereNumber('id')
        ->middleware('permission:academic.update')->name('admin.academic.years.activate');

    CrudRoutes::register('semesters', SemesterController::class, 'academic', 'admin.academic.semesters');
    Route::post('semesters/{id}/activate', [SemesterController::class, 'activate'])->whereNumber('id')
        ->middleware('permission:academic.update')->name('admin.academic.semesters.activate');
});
