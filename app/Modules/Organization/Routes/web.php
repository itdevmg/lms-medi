<?php

declare(strict_types=1);

use App\Core\Crud\CrudRoutes;
use App\Modules\Organization\Http\Controllers\BranchController;
use App\Modules\Organization\Http\Controllers\InstructorProfileController;
use App\Modules\Organization\Http\Controllers\OrganizationController;
use App\Modules\Organization\Http\Controllers\ProfileUserOptionController;
use App\Modules\Organization\Http\Controllers\StudentProfileController;
use App\Modules\Organization\Http\Controllers\StudyProgramController;
use App\Modules\Organization\Http\Controllers\UserScopeController;
use Illuminate\Support\Facades\Route;

/*
 * Organization module — Authenticated Web Routes
 */

Route::middleware('auth')->prefix('admin/organization')->group(function (): void {
    CrudRoutes::register('organizations', OrganizationController::class, 'organization', 'admin.organization.organizations');
    CrudRoutes::register('study-programs', StudyProgramController::class, 'organization', 'admin.organization.study-programs');
    CrudRoutes::register('student-profiles', StudentProfileController::class, 'organization', 'admin.organization.student-profiles');
    CrudRoutes::register('instructor-profiles', InstructorProfileController::class, 'organization', 'admin.organization.instructor-profiles');

    CrudRoutes::register('branches', BranchController::class, 'organization', 'admin.organization.branches');

    // Cakupan pengguna: izin tersendiri (organization.scope), bukan izin CRUD organisasi biasa.
    Route::get('user-scopes', [UserScopeController::class, 'index'])->middleware('permission:organization.scope')->name('admin.organization.user-scopes.index');
    Route::get('user-scopes/create', [UserScopeController::class, 'create'])->middleware('permission:organization.scope')->name('admin.organization.user-scopes.create');
    Route::post('user-scopes', [UserScopeController::class, 'store'])->middleware('permission:organization.scope')->name('admin.organization.user-scopes.store');
    Route::delete('user-scopes/{id}', [UserScopeController::class, 'destroy'])->whereNumber('id')->middleware('permission:organization.scope')->name('admin.organization.user-scopes.destroy');

    Route::get('profile-user-options', ProfileUserOptionController::class)
        ->middleware('permission:organization.create|organization.scope')
        ->name('admin.organization.profile-user-options');
});
