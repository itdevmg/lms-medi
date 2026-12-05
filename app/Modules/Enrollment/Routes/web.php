<?php

declare(strict_types=1);

use App\Modules\Enrollment\Http\Controllers\EnrollmentAccessController;
use App\Modules\Enrollment\Http\Controllers\EnrollmentController;
use App\Modules\Enrollment\Http\Controllers\EnrollmentStatusController;
use App\Modules\Enrollment\Http\Controllers\ParticipantOptionController;
use Illuminate\Support\Facades\Route;

/*
 * Enrollment module — kelola peserta class. Izin umum lewat middleware; hak atas class tertentu
 * (admin class atau pengampu) diperiksa di controller lewat EnrollmentPolicy.
 */

Route::middleware('auth')->prefix('admin/enrollments')->name('admin.enrollments.')->group(function (): void {
    Route::middleware('permission:enrollment.view')->group(function (): void {
        Route::get('/', [EnrollmentController::class, 'index'])->name('index');
        Route::get('participant-options', ParticipantOptionController::class)->name('participant-options');
    });

    Route::middleware('permission:enrollment.create')->group(function (): void {
        Route::get('create', [EnrollmentController::class, 'create'])->name('create');
        Route::post('/', [EnrollmentController::class, 'store'])->name('store');
    });

    Route::put('{id}/extend', EnrollmentAccessController::class)->middleware('permission:enrollment.update')->whereNumber('id')->name('extend');
    Route::put('{id}/status', EnrollmentStatusController::class)->middleware('permission:enrollment.update')->whereNumber('id')->name('status');
});
