<?php

declare(strict_types=1);

use App\Core\Crud\CrudRoutes;
use App\Modules\ClassRoom\Http\Controllers\ClassRoomController;
use App\Modules\ClassRoom\Http\Controllers\ClassWorkspaceController;
use App\Modules\ClassRoom\Http\Controllers\InstructorOptionController;
use Illuminate\Support\Facades\Route;

/*
 * ClassRoom module — Authenticated Web Routes
 */

Route::middleware('auth')->prefix('admin')->group(function (): void {
    CrudRoutes::register('classes', ClassRoomController::class, 'class', 'admin.classes');

    Route::get('classes/{id}/workspace', ClassWorkspaceController::class)->whereNumber('id')->middleware('permission:class.view|teaching.view')->name('admin.classes.workspace');

    Route::get('classes/instructor-options', InstructorOptionController::class)
        ->middleware('permission:class.create|class.update')
        ->name('admin.classes.instructor-options');
});
