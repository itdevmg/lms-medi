<?php

declare(strict_types=1);

use App\Modules\Submission\Http\Controllers\MySubmissionController;
use App\Modules\Submission\Http\Controllers\SubmissionFileController;
use App\Modules\Submission\Http\Controllers\SubmissionReviewController;
use Illuminate\Support\Facades\Route;

/*
 * Submission module — pengumpulan tugas. Izin umum lewat middleware; hak atas tugas/pengumpulan tertentu
 * (peserta aktif, pemilik, pengelola class) diperiksa lewat Policy di controller.
 */

Route::middleware('auth')->group(function (): void {
    Route::middleware('permission:submission.view')->prefix('my/assignments')->name('submission.mine.')->group(function (): void {
        Route::get('/', [MySubmissionController::class, 'index'])->name('index');
        Route::get('{id}', [MySubmissionController::class, 'show'])->whereNumber('id')->name('show');
        Route::post('{id}/submissions', [MySubmissionController::class, 'store'])
            ->middleware(['permission:submission.create', 'throttle:20,1'])->whereNumber('id')->name('store');
    });

    Route::get('admin/assignments/{id}/submissions', SubmissionReviewController::class)
        ->middleware('permission:submission.review')->whereNumber('id')->name('submission.review');

    Route::get('submissions/{id}/file', SubmissionFileController::class)->whereNumber('id')->name('submission.file');
});
