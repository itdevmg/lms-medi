<?php

declare(strict_types=1);

use App\Modules\MyGrade\Http\Controllers\MyGradeController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'permission:mygrade.view'])->get('my/grades', MyGradeController::class)->name('mygrade.index');
