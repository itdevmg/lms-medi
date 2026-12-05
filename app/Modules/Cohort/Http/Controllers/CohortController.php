<?php

declare(strict_types=1);

namespace App\Modules\Cohort\Http\Controllers;

use App\Core\Crud\CrudController;
use App\Core\Crud\CrudService;
use App\Modules\Cohort\Http\Requests\SaveCohortRequest;
use App\Modules\Cohort\Models\Cohort;
use App\Modules\Cohort\Services\CohortService;
use App\Modules\Organization\Services\BranchService;
use Illuminate\Http\RedirectResponse;

final class CohortController extends CrudController
{
    public function __construct(
        private readonly CohortService $service,
        private readonly BranchService $branches,
    ) {}

    /** @return CrudService<Cohort> */
    protected function service(): CrudService
    {
        return $this->service;
    }

    protected function page(): string
    {
        return 'Cohort/Cohort';
    }

    protected function routeName(): string
    {
        return 'admin.cohorts';
    }

    protected function noun(): string
    {
        return 'Rombongan';
    }

    protected function filterKeys(): array
    {
        return ['study_program_id', 'branch_id', 'cohort_year'];
    }

    protected function formProps(): array
    {
        return ['programs' => $this->service->programOptions(), 'branches' => $this->branches->options()];
    }

    public function store(SaveCohortRequest $request): RedirectResponse
    {
        return $this->stored($request, $request->validated());
    }

    public function update(SaveCohortRequest $request, int $id): RedirectResponse
    {
        return $this->updated($request, $id, $request->validated());
    }
}
