<?php

declare(strict_types=1);

namespace App\Modules\Course\Http\Controllers;

use App\Core\Crud\CrudController;
use App\Core\Crud\CrudService;
use App\Modules\Course\Http\Requests\SaveCourseCategoryRequest;
use App\Modules\Course\Models\CourseCategory;
use App\Modules\Course\Services\CourseCategoryService;
use Illuminate\Http\RedirectResponse;

final class CourseCategoryController extends CrudController
{
    public function __construct(
        private readonly CourseCategoryService $service,
    ) {}

    /** @return CrudService<CourseCategory> */
    protected function service(): CrudService
    {
        return $this->service;
    }

    protected function page(): string
    {
        return 'Course/Category';
    }

    protected function routeName(): string
    {
        return 'admin.course-categories';
    }

    protected function noun(): string
    {
        return 'Kategori';
    }

    public function store(SaveCourseCategoryRequest $request): RedirectResponse
    {
        return $this->stored($request, $request->validated());
    }

    public function update(SaveCourseCategoryRequest $request, int $id): RedirectResponse
    {
        return $this->updated($request, $id, $request->validated());
    }
}
