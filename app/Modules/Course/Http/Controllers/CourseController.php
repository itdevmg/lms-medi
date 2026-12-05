<?php

declare(strict_types=1);

namespace App\Modules\Course\Http\Controllers;

use App\Core\Crud\CrudController;
use App\Core\Crud\CrudService;
use App\Modules\Course\Enums\CourseContext;
use App\Modules\Course\Enums\CourseStatus;
use App\Modules\Course\Http\Requests\SaveCourseRequest;
use App\Modules\Course\Models\Course;
use App\Modules\Course\Services\CourseCategoryService;
use App\Modules\Course\Services\CourseService;
use App\Modules\Organization\Services\BranchService;
use App\Modules\Organization\Services\OrganizationService;
use Illuminate\Http\RedirectResponse;

final class CourseController extends CrudController
{
    public function __construct(
        private readonly CourseService $service,
        private readonly CourseCategoryService $categories,
        private readonly OrganizationService $organizations,
        private readonly BranchService $branches,
    ) {}

    /** @return CrudService<Course> */
    protected function service(): CrudService
    {
        return $this->service;
    }

    protected function page(): string
    {
        return 'Course/Course';
    }

    protected function routeName(): string
    {
        return 'admin.courses';
    }

    protected function noun(): string
    {
        return 'Course';
    }

    protected function filterKeys(): array
    {
        return ['context', 'status', 'category_id', 'organization_id', 'is_template'];
    }

    protected function formProps(): array
    {
        return [
            'categories' => $this->categories->options(),
            'contexts' => CourseContext::options(),
            'statuses' => CourseStatus::options(),
            'organizations' => $this->organizations->options(),
            'branches' => $this->branches->options(),
        ];
    }

    public function store(SaveCourseRequest $request): RedirectResponse
    {
        return $this->stored($request, $request->validated());
    }

    public function update(SaveCourseRequest $request, int $id): RedirectResponse
    {
        return $this->updated($request, $id, $request->validated());
    }
}
