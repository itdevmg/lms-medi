<?php

declare(strict_types=1);

namespace App\Modules\Submission\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Assignment\Models\Assignment;
use App\Modules\Learning\Services\SequentialAccess;
use App\Modules\Submission\Http\Requests\SubmitAssignmentRequest;
use App\Modules\Submission\Services\SubmissionListing;
use App\Modules\Submission\Services\SubmissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Halaman peserta (mobile-first): daftar tugas, rincian + riwayat versi sendiri, dan pengumpulan. */
final class MySubmissionController extends Controller
{
    public function __construct(
        private readonly SubmissionListing $listing,
        private readonly SubmissionService $submissions,
    ) {}

    public function index(Request $request): Response
    {
        return Inertia::render('Submission/Mine/Index', ['assignments' => $this->listing->mine($request->user())]);
    }

    public function show(Request $request, int $id): Response
    {
        $assignment = Assignment::query()->findOrFail($id);
        Gate::authorize('submit', $assignment);

        return Inertia::render('Submission/Mine/Show', ['assignment' => $this->listing->detailFor($assignment, $request->user())]);
    }

    public function store(SubmitAssignmentRequest $request, int $id): RedirectResponse
    {
        $assignment = Assignment::query()->findOrFail($id);
        Gate::authorize('submit', $assignment);
        throw_if(app(SequentialAccess::class)->assignmentLocked($request->user(), $assignment), ValidationException::withMessages(['body' => 'Tugas ini terkunci: selesaikan materi Week sebelumnya dahulu.']));

        $this->submissions->submit($assignment, $request->user(), $request->safe()->only(['body', 'url']), $request->file('file'));

        // Kembali ke tugas di dalam pemutar course (bukan halaman terpisah).
        return to_route('learner.player', ['class' => $assignment->class_id, 'item' => "assignment:{$id}"])->with('success', 'Tugas berhasil dikumpulkan.');
    }
}
