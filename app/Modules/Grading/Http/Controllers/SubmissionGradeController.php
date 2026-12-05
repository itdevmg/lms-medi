<?php

declare(strict_types=1);

namespace App\Modules\Grading\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Grading\Http\Requests\GradeSubmissionRequest;
use App\Modules\Grading\Services\GradingService;
use App\Modules\Submission\Models\AssignmentSubmission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** Menilai satu pengumpulan tugas (pengelola class tugas itu). */
final class SubmissionGradeController extends Controller
{
    public function __construct(
        private readonly GradingService $grading,
    ) {}

    public function show(int $id): Response
    {
        $submission = $this->find($id);
        $assignment = $submission->assignment;

        return Inertia::render('Grading/Submission/Grade', [
            'assignment' => ['id' => $assignment->id, 'title' => $assignment->title, 'max_score' => $assignment->max_score, 'late_policy_label' => $assignment->late_policy->label(), 'late_penalty_percent' => $assignment->late_penalty_percent, 'allow_resubmit' => $assignment->allow_resubmit],
            'submission' => [
                'id' => $submission->id, 'student' => $submission->user->only(['name', 'email']), 'version' => $submission->version, 'is_late' => $submission->is_late,
                'submitted_at' => $submission->submitted_at->toIso8601String(), 'body' => $submission->body ?? '', 'url' => $submission->url ?? '',
                'has_file' => $submission->hasFile(), 'original_name' => $submission->original_name ?? '',
                'status' => $submission->status->value, 'status_label' => $submission->status->label(),
                'score' => $submission->score === null ? '' : (string) (float) $submission->score, 'final_score' => $submission->final_score === null ? null : (float) $submission->final_score, 'feedback' => $submission->feedback ?? '',
            ],
        ]);
    }

    public function update(GradeSubmissionRequest $request, int $id): RedirectResponse
    {
        $data = $request->validated();
        $this->grading->gradeSubmission($this->find($id), (float) $data['score'], $data['feedback'] ?? null, (bool) $data['return_for_revision'], $request->user());

        return to_route('submission.review', $this->find($id)->assignment_id)->with('success', 'Penilaian tersimpan.');
    }

    private function find(int $id): AssignmentSubmission
    {
        $submission = AssignmentSubmission::query()->with(['assignment.classRoom', 'user:id,name,email'])->findOrFail($id);
        Gate::authorize('manage', $submission->assignment);

        return $submission;
    }
}
