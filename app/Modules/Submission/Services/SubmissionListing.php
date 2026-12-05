<?php

declare(strict_types=1);

namespace App\Modules\Submission\Services;

use App\Models\User;
use App\Modules\Assignment\Models\Assignment;
use App\Modules\Enrollment\Services\EnrollmentAccess;
use App\Modules\Grading\Services\GradebookService;
use App\Modules\Submission\Enums\SubmissionStatus;
use App\Modules\Submission\Models\AssignmentSubmission;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/** Query murni (CQS) tugas dan pengumpulan. Batas kepemilikan ada di query. */
final class SubmissionListing
{
    public function __construct(
        private readonly GradebookService $gradebook,
        private readonly EnrollmentAccess $access,
    ) {}

    /**
     * Tugas terbit pada class tempat peserta berstatus aktif, beserta status pengumpulan terbarunya.
     *
     * @return array<int, array<string, mixed>>
     */
    public function mine(User $student): array
    {
        $classIds = $this->access->workableClassIds($student);
        $assignments = Assignment::query()
            ->where('is_published', true)
            ->whereIn('class_id', $classIds)
            ->with(['classRoom:id,name,course_id', 'classRoom.course:id,title'])
            ->orderByRaw('due_at is null, due_at asc')
            ->get();
        $latest = $this->latestStatuses($student, $assignments->pluck('id')->all());

        return $assignments->map(fn (Assignment $a): array => [
            'id' => $a->id,
            'title' => $a->title,
            'course_title' => $a->classRoom->course->title,
            'class_name' => $a->classRoom->name,
            'due_at' => $a->due_at?->toIso8601String(),
            'is_past_due' => $a->isPastDue(),
            'status' => $latest[$a->id] ?? 'not_submitted',
        ])->all();
    }

    /**
     * Rincian tugas untuk peserta: riwayat versi miliknya sendiri dan apakah masih boleh mengumpulkan.
     *
     * @return array<string, mixed>
     */
    public function detailFor(Assignment $assignment, User $student): array
    {
        $assignment->loadMissing(['classRoom:id,name,course_id', 'classRoom.course:id,title']);
        $submissions = AssignmentSubmission::query()
            ->where('assignment_id', $assignment->getKey())
            ->where('user_id', $student->getKey())
            ->orderByDesc('version')
            ->get();

        $published = $this->gradebook->isPublished('assignment', $assignment->getKey());
        $blocked = match (true) {
            $assignment->isPastDue() && ! $assignment->late_policy->acceptsLate() => 'Tenggat pengumpulan sudah lewat.',
            $submissions->isNotEmpty() && ! $assignment->allow_resubmit && $submissions->first()->status !== SubmissionStatus::ReturnedForRevision => 'Tugas ini hanya dapat dikumpulkan satu kali.',
            default => null,
        };

        return [
            'id' => $assignment->id,
            'title' => $assignment->title,
            'description' => $assignment->description ?? '',
            'course_title' => $assignment->classRoom->course->title,
            'class_name' => $assignment->classRoom->name,
            'due_at' => $assignment->due_at?->toIso8601String(),
            'is_past_due' => $assignment->isPastDue(),
            'late_policy_label' => $assignment->late_policy->label(),
            'late_penalty_percent' => $assignment->late_penalty_percent,
            'allow_resubmit' => $assignment->allow_resubmit,
            'can_submit' => $blocked === null,
            'blocked_reason' => $blocked,
            'max_kb' => (int) config('learning.submission_max_kb'),
            'max_score' => $assignment->max_score,
            // Nilai & umpan balik baru terlihat setelah pengajar menerbitkan komponen nilai ini.
            'submissions' => $submissions->map(fn (AssignmentSubmission $s): array => $this->present($s) + ['grade' => $published && $s->final_score !== null ? ['score' => (float) $s->score, 'final_score' => (float) $s->final_score, 'feedback' => $s->feedback ?? '', 'is_late' => $s->is_late] : null])->all(),
        ];
    }

    /**
     * Daftar pengumpulan satu tugas untuk pengelola (semua versi, terbaru lebih dulu).
     *
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function forReview(Assignment $assignment, int $perPage = 20): LengthAwarePaginator
    {
        return AssignmentSubmission::query()
            ->where('assignment_id', $assignment->getKey())
            ->with('user:id,name,email')
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->paginate(min(max($perPage, 5), 100))
            ->through(fn (AssignmentSubmission $s): array => $this->reviewRow($s));
    }

    /** @return array<string, mixed> */
    private function reviewRow(AssignmentSubmission $s): array
    {
        $row = $this->present($s);
        $row['user_name'] = $s->user->name;
        $row['user_email'] = $s->user->email;

        return $row;
    }

    /** @return array<string, mixed> */
    private function present(AssignmentSubmission $s): array
    {
        return [
            'id' => $s->id,
            'version' => $s->version,
            'status' => $s->status->value,
            'status_label' => $s->status->label(),
            'submitted_at' => $s->submitted_at->toIso8601String(),
            'body' => $s->body ?? '',
            'url' => $s->url ?? '',
            'has_file' => $s->hasFile(),
            'original_name' => $s->original_name ?? '',
            'size_bytes' => $s->size_bytes,
        ];
    }

    /**
     * @param  array<int, mixed>  $assignmentIds
     * @return array<int, string>
     */
    private function latestStatuses(User $student, array $assignmentIds): array
    {
        $rows = AssignmentSubmission::query()
            ->where('user_id', $student->getKey())
            ->whereIn('assignment_id', $assignmentIds)
            ->orderBy('version')
            ->get(['assignment_id', 'status']);

        $result = [];
        foreach ($rows as $row) {
            $result[$row->assignment_id] = $row->status->value; // versi terakhir menimpa yang lama
        }

        return $result;
    }
}
