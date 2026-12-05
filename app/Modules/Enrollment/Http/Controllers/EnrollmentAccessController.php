<?php

declare(strict_types=1);

namespace App\Modules\Enrollment\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Enrollment\Services\EnrollmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Memperpanjang masa akses satu peserta (admin class/pengampu; tercatat di audit). */
final class EnrollmentAccessController extends Controller
{
    public function __construct(
        private readonly EnrollmentService $enrollments,
    ) {}

    public function __invoke(Request $request, int $id): RedirectResponse
    {
        $enrollment = Enrollment::query()->with('classRoom')->findOrFail($id);
        Gate::authorize('update', $enrollment);
        $months = $request->validate(['months' => ['required', 'integer', 'between:1,36']])['months'];

        $this->enrollments->extendAccess($enrollment, (int) $months, $request->user());

        return back()->with('success', "Akses diperpanjang {$months} bulan.");
    }
}
