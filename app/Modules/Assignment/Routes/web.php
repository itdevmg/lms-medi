<?php

declare(strict_types=1);

use App\Core\Crud\CrudRoutes;
use App\Modules\Assignment\Http\Controllers\AssignmentController;
use Illuminate\Support\Facades\Route;

/*
 * Assignment module — pengelolaan tugas oleh admin class/pengampu. Hak atas class tertentu diperiksa di service.
 */

Route::middleware('auth')->prefix('admin')->group(function (): void {
    CrudRoutes::register('assignments', AssignmentController::class, 'assignment', 'admin.assignments');
});
