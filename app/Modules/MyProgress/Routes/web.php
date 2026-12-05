<?php

declare(strict_types=1);

use App\Modules\MyProgress\Http\Controllers\MyProgressController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'permission:myprogress.view'])->get('my/progress', MyProgressController::class)->name('myprogress.index');
