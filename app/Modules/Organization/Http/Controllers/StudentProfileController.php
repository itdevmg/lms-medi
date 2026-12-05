<?php

declare(strict_types=1);

namespace App\Modules\Organization\Http\Controllers;

use App\Core\Crud\CrudController;
use App\Core\Crud\CrudService;
use App\Modules\Organization\Http\Requests\SaveStudentProfileRequest;
use App\Modules\Organization\Models\StudentProfile;
use App\Modules\Organization\Services\BranchService;
use App\Modules\Organization\Services\StudentProfileService;
use App\Modules\Organization\Services\StudyProgramService;
use Illuminate\Http\RedirectResponse;

final class StudentProfileController extends CrudController
{
    public function __construct(
        private readonly StudentProfileService $service,
        private readonly StudyProgramService $programs,
        private readonly BranchService $branches,
    ) {}

    /** @return CrudService<StudentProfile> */
    protected function service(): CrudService
    {
        return $this->service;
    }

    protected function page(): string
    {
        return 'Organization/StudentProfile';
    }

    protected function routeName(): string
    {
        return 'admin.organization.student-profiles';
    }

    protected function noun(): string
    {
        return 'Profil mahasiswa';
    }

    protected function filterKeys(): array
    {
        return ['study_program_id', 'cohort_year'];
    }

    protected function formProps(): array
    {
        return [
            'studyPrograms' => $this->programs->options(),
            'branches' => $this->branches->options(),
        ];
    }

    public function store(SaveStudentProfileRequest $request): RedirectResponse
    {
        return $this->stored($request, $request->validated());
    }

    public function update(SaveStudentProfileRequest $request, int $id): RedirectResponse
    {
        return $this->updated($request, $id, $request->validated());
    }
}
