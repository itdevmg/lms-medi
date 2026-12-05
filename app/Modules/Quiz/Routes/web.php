<?php

declare(strict_types=1);

use App\Core\Crud\CrudRoutes;
use App\Modules\Quiz\Http\Controllers\QuestionOptionController;
use App\Modules\Quiz\Http\Controllers\QuizController;
use Illuminate\Support\Facades\Route;

/*
 * Quiz module — pengelolaan quiz oleh admin class/pengampu. Hak atas class tertentu diperiksa di service.
 */

Route::middleware('auth')->prefix('admin')->group(function (): void {
    CrudRoutes::register('quizzes', QuizController::class, 'quiz', 'admin.quizzes');

    Route::get('quizzes/question-options', QuestionOptionController::class)
        ->middleware('permission:quiz.create|quiz.update')->name('admin.quizzes.question-options');
});
