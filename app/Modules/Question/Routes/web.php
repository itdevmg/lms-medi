<?php

declare(strict_types=1);

use App\Core\Crud\CrudRoutes;
use App\Modules\Question\Http\Controllers\QuestionController;
use Illuminate\Support\Facades\Route;

/*
 * Question module — bank soal per course (desktop-first). Hak atas soal diperiksa lewat QuestionPolicy di service.
 */

Route::middleware('auth')->prefix('admin')->group(function (): void {
    CrudRoutes::register('questions', QuestionController::class, 'question', 'admin.questions');
});
