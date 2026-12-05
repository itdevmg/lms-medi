<?php

declare(strict_types=1);

namespace App\Modules\Curriculum\Http\Controllers;

use App\Core\Crud\CrudController;
use App\Core\Crud\CrudService;
use App\Modules\Academic\Services\SemesterService;
use App\Modules\Cohort\Services\CohortService;
use App\Modules\Curriculum\Http\Requests\SaveCurriculumItemRequest;
use App\Modules\Curriculum\Models\CurriculumItem;
use App\Modules\Curriculum\Services\CurriculumService;
use Illuminate\Http\RedirectResponse;

/** Paket matkul per program studi + semester (admin pusat). Tanpa halaman ubah: hapus lalu tambah baru. */
final class CurriculumController extends CrudController
{
    public function __construct(
        private readonly CurriculumService $service,
        private readonly CohortService $cohorts,
        private readonly SemesterService $semesters,
    ) {}

    /** @return CrudService<CurriculumItem> */
    protected function service(): CrudService
    {
        return $this->service;
    }

    protected function page(): string
    {
        return 'Curriculum/Item';
    }

    protected function routeName(): string
    {
        return 'admin.curriculum';
    }

    protected function noun(): string
    {
        return 'Matkul paket';
    }

    protected function filterKeys(): array
    {
        return ['study_program_id', 'semester_id'];
    }

    protected function formProps(): array
    {
        return ['programs' => $this->cohorts->programOptions(), 'semesters' => $this->semesters->options(), 'courses' => $this->service->courseOptions()];
    }

    public function store(SaveCurriculumItemRequest $request): RedirectResponse
    {
        return $this->stored($request, $request->validated());
    }
}
