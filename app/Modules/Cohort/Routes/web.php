<?php

declare(strict_types=1);

use App\Core\Crud\CrudRoutes;
use App\Modules\Cohort\Http\Controllers\CohortController;
use App\Modules\Cohort\Http\Controllers\CohortProvisionController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('admin')->group(function (): void {
    CrudRoutes::register('cohorts', CohortController::class, 'cohort', 'admin.cohorts');

    Route::middleware('permission:cohort.provision')->group(function (): void {
        Route::get('cohorts/{id}/provision', [CohortProvisionController::class, 'show'])->whereNumber('id')->name('admin.cohorts.provision');
        Route::post('cohorts/{id}/provision', [CohortProvisionController::class, 'store'])->whereNumber('id')->name('admin.cohorts.provision.store');
    });
});
