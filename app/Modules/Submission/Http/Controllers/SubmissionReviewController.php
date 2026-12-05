<?php

declare(strict_types=1);

namespace App\Modules\Submission\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Assignment\Models\Assignment;
use App\Modules\Submission\Services\SubmissionListing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** Daftar pengumpulan satu tugas untuk pengelola class (penilaian: M7). */
final class SubmissionReviewController extends Controller
{
    public function __construct(
        private readonly SubmissionListing $listing,
    ) {}

    public function __invoke(Request $request, int $id): Response
    {
        $assignment = Assignment::query()->with(['classRoom:id,name,course_id', 'classRoom.course:id,code,title'])->findOrFail($id);
        Gate::authorize('manage', $assignment);

        return Inertia::render('Submission/Review/Index', [
            'assignment' => [
                'id' => $assignment->id,
                'title' => $assignment->title,
                'class_label' => "{$assignment->classRoom->course->code} — {$assignment->classRoom->name}",
            ],
            'items' => $this->listing->forReview($assignment, (int) $request->query('per_page', 20)),
        ]);
    }
}
