<?php

declare(strict_types=1);

namespace App\Modules\Academic\Http\Controllers;

use App\Core\Crud\CrudController;
use App\Core\Crud\CrudService;
use App\Modules\Academic\Http\Requests\SaveSemesterRequest;
use App\Modules\Academic\Models\Semester;
use App\Modules\Academic\Services\AcademicYearService;
use App\Modules\Academic\Services\SemesterService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class SemesterController extends CrudController
{
    public function __construct(
        private readonly SemesterService $service,
        private readonly AcademicYearService $years,
    ) {}

    /** @return CrudService<Semester> */
    protected function service(): CrudService
    {
        return $this->service;
    }

    protected function page(): string
    {
        return 'Academic/Semester';
    }

    protected function routeName(): string
    {
        return 'admin.academic.semesters';
    }

    protected function noun(): string
    {
        return 'Semester';
    }

    protected function filterKeys(): array
    {
        return ['academic_year_id'];
    }

    protected function formProps(): array
    {
        return ['years' => $this->years->options()];
    }

    public function store(SaveSemesterRequest $request): RedirectResponse
    {
        return $this->stored($request, $request->validated());
    }

    public function update(SaveSemesterRequest $request, int $id): RedirectResponse
    {
        return $this->updated($request, $id, $request->validated());
    }

    public function activate(Request $request, int $id): RedirectResponse
    {
        $this->service->activate($id, $request->user());

        return back()->with('success', 'Semester diaktifkan.');
    }
}
