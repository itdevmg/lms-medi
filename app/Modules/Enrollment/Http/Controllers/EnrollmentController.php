<?php

declare(strict_types=1);

namespace App\Modules\Enrollment\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\ClassRoom\Services\ClassRoomService;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Http\Requests\EnrollParticipantsRequest;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Enrollment\Services\EnrollmentListing;
use App\Modules\Enrollment\Services\EnrollmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

final class EnrollmentController extends Controller
{
    public function __construct(
        private readonly EnrollmentService $enrollments,
        private readonly EnrollmentListing $listing,
        private readonly ClassRoomService $classes,
    ) {}

    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'sort', 'direction', 'per_page', 'class_id', 'status']);

        return Inertia::render('Enrollment/Index', [
            'items' => $this->listing->paginate($request->user(), $filters),
            'filters' => $filters,
            'classes' => $this->classes->manageableOptions($request->user()),
            'statuses' => EnrollmentStatus::options(),
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('Enrollment/Create', [
            'classes' => $this->classes->manageableOptions($request->user()),
            'class_id' => (string) $request->query('class_id', ''),
        ]);
    }

    public function store(EnrollParticipantsRequest $request): RedirectResponse
    {
        $class = $this->classes->find($request->integer('class_id'));
        Gate::authorize('manageClass', [Enrollment::class, $class]);

        $result = $this->enrollments->enroll($class, array_values(array_map('intval', $request->validated('user_ids'))), $request->user());

        return to_route('admin.enrollments.index', ['class_id' => $class->id])
            ->with('success', "{$result['enrolled']} peserta didaftarkan".($result['skipped'] > 0 ? ", {$result['skipped']} dilewati (sudah terdaftar)." : '.'));
    }
}
