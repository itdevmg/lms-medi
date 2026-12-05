<?php

declare(strict_types=1);

use App\Modules\Grading\Http\Controllers\AttemptGradeController;
use App\Modules\Grading\Http\Controllers\GradebookController;
use App\Modules\Grading\Http\Controllers\SubmissionGradeController;
use Illuminate\Support\Facades\Route;

/*
 * Grading module — penilaian & gradebook untuk pengelola class. Izin umum lewat middleware; hak atas class/tugas/quiz
 * tertentu lewat Policy di controller.
 */

Route::middleware('auth')->prefix('admin')->group(function (): void {
    Route::middleware('permission:grading.view')->group(function (): void {
        Route::get('gradebook', [GradebookController::class, 'index'])->name('admin.gradebook.index');
        Route::get('gradebook/{class}', [GradebookController::class, 'show'])->whereNumber('class')->name('admin.gradebook.show');
        Route::get('submissions/{id}/grade', [SubmissionGradeController::class, 'show'])->whereNumber('id')->name('admin.submissions.grade');
        Route::get('attempts/{id}', [AttemptGradeController::class, 'show'])->whereNumber('id')->name('admin.attempts.show');
    });

    Route::middleware('permission:grading.manage')->group(function (): void {
        Route::put('gradebook/{class}/weights', [GradebookController::class, 'weights'])->whereNumber('class')->name('admin.gradebook.weights');
        Route::post('gradebook/items/{item}/publish', [GradebookController::class, 'publish'])->whereNumber('item')->name('admin.gradebook.publish');
        Route::put('submissions/{id}/grade', [SubmissionGradeController::class, 'update'])->whereNumber('id')->name('admin.submissions.grade.update');
        Route::put('attempts/{id}/essays', [AttemptGradeController::class, 'update'])->whereNumber('id')->name('admin.attempts.essays');
    });
});
