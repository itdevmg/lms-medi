<?php

declare(strict_types=1);

namespace App\Modules\Enrollment\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Http\Requests\ChangeEnrollmentStatusRequest;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Enrollment\Services\EnrollmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/** Ubah status satu enrollment (setujui, tolak, tangguhkan, keluarkan, selesai). Perubahan tercatat di riwayat + audit. */
final class EnrollmentStatusController extends Controller
{
    public function __construct(
        private readonly EnrollmentService $enrollments,
    ) {}

    public function __invoke(ChangeEnrollmentStatusRequest $request, int $id): RedirectResponse
    {
        $enrollment = Enrollment::query()->with('classRoom')->findOrFail($id);
        Gate::authorize('update', $enrollment);

        $to = EnrollmentStatus::from($request->validated('status'));
        $this->enrollments->changeStatus($enrollment, $to, $request->user(), $request->validated('reason'));

        return back()->with('success', "Status diubah menjadi {$to->label()}.");
    }
}
