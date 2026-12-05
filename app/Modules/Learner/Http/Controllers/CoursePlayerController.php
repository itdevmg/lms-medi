<?php

declare(strict_types=1);

namespace App\Modules\Learner\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Assignment\Models\Assignment;
use App\Modules\Attempt\Services\AttemptQuery;
use App\Modules\ClassRoom\Models\ClassRoom;
use App\Modules\Enrollment\Services\EnrollmentAccess;
use App\Modules\Learner\Services\CoursePlayerService;
use App\Modules\Quiz\Models\Quiz;
use App\Modules\Submission\Services\SubmissionListing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Pemutar course peserta: susunan week, materi aktif, dan penanda selesai. Hanya untuk enrollment aktif pada class itu. */
final class CoursePlayerController extends Controller
{
    public function __construct(
        private readonly CoursePlayerService $player,
        private readonly EnrollmentAccess $enrollments,
        private readonly AttemptQuery $attempts,
        private readonly SubmissionListing $submissions,
    ) {}

    public function show(Request $request, int $class): Response|RedirectResponse
    {
        $model = $this->authorizedClass($request, $class);
        $built = $this->player->build($model, $request->user());
        $order = $built['order'];

        // Item aktif: dari query (bila valid), selain itu yang pertama belum selesai.
        $requested = (string) $request->query('item', '');
        $items = collect($built['weeks'])->flatMap(fn (array $w): array => $w['items']);

        // Akses berurutan: item pada Week/quiz yang masih terkunci tidak dapat dibuka (server menolak, bukan hanya UI).
        $locked = $items->firstWhere('key', $requested);
        if ($locked !== null && $locked['locked']) {
            return to_route('learner.player', ['class' => $model->getKey()])->with('warning', $locked['lock_reason']);
        }

        $first = $items->first(fn (array $i): bool => ! $i['done'] && ! $i['locked']) ?? $items->first(fn (array $i): bool => ! $i['locked']);
        $key = in_array($requested, $order, true) ? $requested : ($first['key'] ?? ($order[0] ?? null));
        $position = $key === null ? false : array_search($key, $order, true);

        return Inertia::render('Learner/Player', [
            'class' => $model->only(['id', 'name']) + ['course_title' => $model->course->title],
            'weeks' => $built['weeks'],
            'progress' => $built['progress'],
            'current' => $key === null ? null : ['key' => $key, 'prev' => $position > 0 ? $order[$position - 1] : null, 'next' => $order[$position + 1] ?? null],
            'material' => $key !== null && str_starts_with($key, 'material:') ? $this->player->material($model, (int) substr($key, 9)) : null,
            'quiz' => $key !== null && str_starts_with($key, 'quiz:') ? $this->quizPanel($request, $model, (int) substr($key, 5)) : null,
            'assignment' => $key !== null && str_starts_with($key, 'assignment:') ? $this->assignmentPanel($request, $model, (int) substr($key, 11)) : null,
        ]);
    }

    public function complete(Request $request, int $class, int $material): RedirectResponse
    {
        $model = $this->authorizedClass($request, $class);
        $this->player->complete($model, $material, $request->user());

        $next = (string) $request->input('next', '');

        return to_route('learner.player', ['class' => $class] + (preg_match('/^(material|quiz|assignment):\d+$/', $next) === 1 ? ['item' => $next] : []));
    }

    /**
     * Rincian quiz untuk panel di dalam pemutar (aturan, riwayat attempt, mulai/lanjutkan). Mengerjakan baru boleh bagi peserta aktif.
     *
     * @return array<string, mixed>
     */
    private function quizPanel(Request $request, ClassRoom $class, int $quizId): array
    {
        $quiz = Quiz::query()->where('class_id', $class->getKey())->where('is_published', true)->findOrFail($quizId);
        $detail = $this->attempts->detailFor($quiz, $request->user());
        $detail['can_start'] = $detail['can_start'] && $this->enrollments->isActiveInClass($request->user(), $class->getKey());

        return $detail;
    }

    /**
     * Rincian tugas (instruksi, tenggat, form pengumpulan, riwayat versi sendiri) untuk panel di dalam pemutar.
     *
     * @return array<string, mixed>
     */
    private function assignmentPanel(Request $request, ClassRoom $class, int $assignmentId): array
    {
        $assignment = Assignment::query()->where('class_id', $class->getKey())->where('is_published', true)->findOrFail($assignmentId);
        $detail = $this->submissions->detailFor($assignment, $request->user());
        if (! $this->enrollments->isActiveInClass($request->user(), $class->getKey())) {
            $detail['can_submit'] = false;
            $detail['blocked_reason'] ??= 'Pengumpulan hanya untuk peserta aktif.';
        }

        return $detail;
    }

    private function authorizedClass(Request $request, int $classId): ClassRoom
    {
        $class = ClassRoom::query()->with('course:id,title')->findOrFail($classId);
        abort_unless($this->enrollments->canRead($request->user(), $class->getKey()), 403);

        return $class;
    }
}
