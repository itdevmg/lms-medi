<?php

declare(strict_types=1);

namespace App\Modules\Organization\Http\Controllers;

use App\Core\Crud\CrudController;
use App\Core\Crud\CrudService;
use App\Modules\Organization\Enums\Degree;
use App\Modules\Organization\Http\Requests\SaveStudyProgramRequest;
use App\Modules\Organization\Models\StudyProgram;
use App\Modules\Organization\Services\OrganizationService;
use App\Modules\Organization\Services\StudyProgramService;
use Illuminate\Http\RedirectResponse;

final class StudyProgramController extends CrudController
{
    public function __construct(
        private readonly StudyProgramService $service,
        private readonly OrganizationService $organizations,
    ) {}

    /** @return CrudService<StudyProgram> */
    protected function service(): CrudService
    {
        return $this->service;
    }

    protected function page(): string
    {
        return 'Organization/StudyProgram';
    }

    protected function routeName(): string
    {
        return 'admin.organization.study-programs';
    }

    protected function noun(): string
    {
        return 'Program studi';
    }

    protected function filterKeys(): array
    {
        return ['organization_id', 'degree'];
    }

    protected function formProps(): array
    {
        return [
            'organizations' => $this->organizations->options(),
            'degrees' => Degree::options(),
        ];
    }

    public function store(SaveStudyProgramRequest $request): RedirectResponse
    {
        return $this->stored($request, $request->validated());
    }

    public function update(SaveStudyProgramRequest $request, int $id): RedirectResponse
    {
        return $this->updated($request, $id, $request->validated());
    }
}
