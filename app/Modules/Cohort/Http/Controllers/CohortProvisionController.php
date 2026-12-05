<?php

declare(strict_types=1);

namespace App\Modules\Cohort\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Models\Semester;
use App\Modules\Academic\Services\SemesterService;
use App\Modules\Cohort\Models\Cohort;
use App\Modules\Cohort\Services\CohortProvisioning;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Daftar ulang rombongan: pratinjau paket matkul lalu siapkan class + daftarkan seluruh mahasiswa rombongan. */
final class CohortProvisionController extends Controller
{
    public function __construct(
        private readonly CohortProvisioning $provisioning,
        private readonly SemesterService $semesters,
    ) {}

    public function show(Request $request, int $id): Response
    {
        $cohort = Cohort::query()->with(['studyProgram:id,name', 'branch:id,name'])->findOrFail($id);
        $semester = $request->filled('semester_id') ? Semester::query()->find($request->integer('semester_id')) : null;

        return Inertia::render('Cohort/Provision', [
            'cohort' => ['id' => $cohort->id, 'name' => $cohort->name, 'program' => $cohort->studyProgram->name, 'branch' => $cohort->branch->name, 'year' => $cohort->cohort_year],
            'semesters' => $this->semesters->options(),
            'semester_id' => $semester === null ? '' : (string) $semester->id,
            'preview' => $semester === null ? null : $this->provisioning->preview($cohort, $semester),
        ]);
    }

    public function store(Request $request, int $id): RedirectResponse
    {
        $cohort = Cohort::query()->findOrFail($id);
        $semester = Semester::query()->findOrFail((int) $request->validate(['semester_id' => ['required', 'integer']])['semester_id']);

        $r = $this->provisioning->provision($cohort, $semester, $request->user());

        return to_route('admin.cohorts.provision', ['id' => $id, 'semester_id' => $semester->id])
            ->with('success', "{$r['classes_created']} class dibuat, {$r['enrolled']} peserta didaftarkan ({$r['skipped']} sudah terdaftar)".($r['without_instructor'] > 0 ? ". {$r['without_instructor']} class belum punya dosen." : '.'));
    }
}
