<?php

declare(strict_types=1);

namespace App\Modules\ClassRoom\Http\Controllers;

use App\Core\Crud\CrudController;
use App\Core\Crud\CrudService;
use App\Modules\Academic\Services\SemesterService;
use App\Modules\ClassRoom\Enums\ClassStatus;
use App\Modules\ClassRoom\Http\Requests\SaveClassRequest;
use App\Modules\ClassRoom\Models\ClassRoom;
use App\Modules\ClassRoom\Services\ClassRoomService;
use App\Modules\Course\Services\CourseService;
use App\Modules\Organization\Services\BranchService;
use Illuminate\Http\RedirectResponse;

final class ClassRoomController extends CrudController
{
    public function __construct(
        private readonly ClassRoomService $service,
        private readonly CourseService $courses,
        private readonly SemesterService $semesters,
        private readonly BranchService $branches,
    ) {}

    /** @return CrudService<ClassRoom> */
    protected function service(): CrudService
    {
        return $this->service;
    }

    protected function page(): string
    {
        return 'ClassRoom/Class';
    }

    protected function routeName(): string
    {
        return 'admin.classes';
    }

    protected function noun(): string
    {
        return 'Class';
    }

    protected function filterKeys(): array
    {
        return ['course_id', 'semester_id', 'status'];
    }

    protected function formProps(): array
    {
        return [
            'courses' => $this->courses->publishedOptions(),
            'semesters' => $this->semesters->options(),
            'statuses' => ClassStatus::options(),
            'branches' => $this->branches->options(),
        ];
    }

    public function store(SaveClassRequest $request): RedirectResponse
    {
        return $this->stored($request, $request->validated());
    }

    public function update(SaveClassRequest $request, int $id): RedirectResponse
    {
        return $this->updated($request, $id, $request->validated());
    }
}
