<?php

declare(strict_types=1);

namespace App\Modules\Academic\Http\Controllers;

use App\Core\Crud\CrudController;
use App\Core\Crud\CrudService;
use App\Modules\Academic\Http\Requests\SaveAcademicYearRequest;
use App\Modules\Academic\Models\AcademicYear;
use App\Modules\Academic\Services\AcademicYearService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class AcademicYearController extends CrudController
{
    public function __construct(
        private readonly AcademicYearService $service,
    ) {}

    /** @return CrudService<AcademicYear> */
    protected function service(): CrudService
    {
        return $this->service;
    }

    protected function page(): string
    {
        return 'Academic/AcademicYear';
    }

    protected function routeName(): string
    {
        return 'admin.academic.years';
    }

    protected function noun(): string
    {
        return 'Tahun akademik';
    }

    public function store(SaveAcademicYearRequest $request): RedirectResponse
    {
        return $this->stored($request, $request->validated());
    }

    public function update(SaveAcademicYearRequest $request, int $id): RedirectResponse
    {
        return $this->updated($request, $id, $request->validated());
    }

    public function activate(Request $request, int $id): RedirectResponse
    {
        $this->service->activate($id, $request->user());

        return back()->with('success', 'Tahun akademik diaktifkan.');
    }
}
