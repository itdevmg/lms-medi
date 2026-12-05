<?php

declare(strict_types=1);

use App\Core\Crud\CrudRoutes;
use App\Modules\Course\Http\Controllers\CourseCategoryController;
use App\Modules\Course\Http\Controllers\CourseController;
use App\Modules\Course\Http\Controllers\CourseStatusController;
use App\Modules\Course\Http\Controllers\CourseThumbnailController;
use Illuminate\Support\Facades\Route;

/*
 * Course module — Authenticated Web Routes
 */

Route::middleware('auth')->prefix('admin')->group(function (): void {
    CrudRoutes::register('courses', CourseController::class, 'course', 'admin.courses');
    foreach (['publish', 'archive', 'restore'] as $action) {
        Route::post("courses/{id}/{$action}", [CourseStatusController::class, $action])->whereNumber('id')
            ->middleware('permission:course.publish')->name("admin.courses.{$action}");
    }

    Route::get('courses/{id}/thumbnail', CourseThumbnailController::class)->whereNumber('id')->name('admin.courses.thumbnail');

    CrudRoutes::register('course-categories', CourseCategoryController::class, 'course', 'admin.course-categories');
});
