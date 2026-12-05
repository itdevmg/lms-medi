<?php

declare(strict_types=1);

use App\Modules\Attempt\Http\Controllers\AttemptController;
use App\Modules\Attempt\Http\Controllers\AttemptOperationsController;
use App\Modules\Attempt\Http\Controllers\AttemptReviewController;
use App\Modules\Attempt\Http\Controllers\MyQuizController;
use Illuminate\Support\Facades\Route;

/*
 * Attempt module — mengerjakan quiz. Izin umum lewat middleware; hak atas quiz tertentu lewat QuizPolicy,
 * kepemilikan attempt lewat QuizAttemptService::findMine.
 */

Route::middleware('auth')->group(function (): void {
    Route::middleware('permission:attempt.view')->prefix('my')->name('attempt.')->group(function (): void {
        Route::get('quizzes', [MyQuizController::class, 'index'])->name('mine.index');
        Route::get('quizzes/{id}', [MyQuizController::class, 'show'])->whereNumber('id')->name('mine.show');

        Route::middleware('permission:attempt.take')->group(function (): void {
            Route::post('quizzes/{id}/start', [MyQuizController::class, 'start'])->middleware('throttle:30,1')->whereNumber('id')->name('start');
            Route::get('attempts/{id}', [AttemptController::class, 'take'])->whereNumber('id')->name('take');
            Route::post('attempts/{id}/answers', [AttemptController::class, 'answer'])->middleware('throttle:240,1')->whereNumber('id')->name('answer');
            Route::post('attempts/{id}/submit', [AttemptController::class, 'submit'])->whereNumber('id')->name('submit');
        });
    });

    Route::middleware('permission:grading.manage')->group(function (): void {
        Route::put('admin/attempts/{id}/extend', [AttemptOperationsController::class, 'extend'])->whereNumber('id')->name('attempt.extend');
        Route::post('admin/quizzes/{quiz}/extra-attempts', [AttemptOperationsController::class, 'extraAttempt'])->whereNumber('quiz')->name('attempt.extra');
    });

    Route::get('admin/quizzes/{id}/attempts', AttemptReviewController::class)
        ->middleware('permission:attempt.review')->whereNumber('id')->name('attempt.review');
});
