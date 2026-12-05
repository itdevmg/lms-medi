<?php

declare(strict_types=1);

namespace App\Modules\Progress\Services;

use App\Models\User;
use App\Modules\Attempt\Services\QuizPassing;
use App\Modules\ClassRoom\Models\ClassRoom;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Learner\Services\CoursePlayerService;
use App\Modules\Progress\Models\LearningHistory;
use App\Modules\Submission\Services\SubmissionDone;
use Illuminate\Support\Facades\DB;

/** Query murni (CQS) progress: rekap per class untuk pengelola, dan ringkasan + riwayat untuk peserta sendiri. */
final class ProgressReport
{
    public function __construct(
        private readonly CoursePlayerService $player,
        private readonly ProgressCalculator $calculator,
        private readonly QuizPassing $passing,
        private readonly SubmissionDone $submissions,
    ) {}

    /**
     * Rekap peserta satu class (dihitung dengan beberapa query agregat, bukan per peserta).
     *
     * @return array<string, mixed>
     */
    public function forClass(ClassRoom $class): array
    {
        $items = $this->player->visibleItems($class);
        $total = count($items['materials']) + count($items['quizzes']) + count($items['assignments']);
        $users = Enrollment::query()->where('class_id', $class->getKey())->whereIn('status', ['active', 'completed'])->with('user:id,name,email')->get()->sortBy('user.name');
        $ids = $users->pluck('user_id');

        $materials = DB::table('material_completions')->whereIn('user_id', $ids)->whereIn('material_id', $items['materials'])->groupBy('user_id')->selectRaw('user_id, count(*) as n')->pluck('n', 'user_id');
        $quizzes = $this->passing->passedCountByUser(array_values($ids->map(fn ($id): int => (int) $id)->all()), $items['quizzes']);
        $assignments = $this->submissions->doneCountByUser(array_values($ids->map(fn ($id): int => (int) $id)->all()), $items['assignments']);
        $sticky = LearningHistory::query()->where('class_id', $class->getKey())->where('event', LearningHistory::COURSE_COMPLETED)->whereIn('user_id', $ids)->pluck('user_id')->flip();
        $last = LearningHistory::query()->where('class_id', $class->getKey())->whereIn('user_id', $ids)->groupBy('user_id')->selectRaw('user_id, max(created_at) as at')->pluck('at', 'user_id');

        $rows = $users->map(function (Enrollment $e) use ($materials, $quizzes, $assignments, $sticky, $last, $total): array {
            $done = (int) ($materials[$e->user_id] ?? 0) + (int) ($quizzes[$e->user_id] ?? 0) + (int) ($assignments[$e->user_id] ?? 0);
            $status = $this->calculator->status($done, $total, isset($sticky[$e->user_id]));

            return [
                'user_id' => $e->user_id, 'name' => $e->user->name, 'email' => $e->user->email,
                'done' => $done, 'total' => $total, 'percent' => $this->calculator->percent($done, $total),
                'status' => $status, 'status_label' => $this->calculator->label($status),
                'last_activity' => $last[$e->user_id] ?? null,
            ];
        })->values()->all();

        $completed = count(array_filter($rows, fn (array $r): bool => $r['status'] === ProgressCalculator::COMPLETED));

        return [
            'summary' => ['participants' => count($rows), 'completed' => $completed, 'average' => $rows === [] ? 0 : (int) round(array_sum(array_column($rows, 'percent')) / count($rows)), 'total_items' => $total],
            'rows' => $rows,
        ];
    }

    /**
     * Ringkasan dan riwayat terbaru peserta sendiri.
     *
     * @return array{courses: array<int, array<string, mixed>>, history: array<int, array<string, mixed>>}
     */
    public function forStudent(User $user, int $historyLimit = 20): array
    {
        $open = array_values(array_filter($this->player->myCourses($user), fn (array $c): bool => $c['can_open'] && $c['progress'] !== null));
        $courses = array_map(fn (array $c): array => [
            'class_id' => $c['class_id'], 'course_title' => $c['course_title'], 'class_name' => $c['class_name'],
            'progress' => $c['progress'], 'status_label' => $this->calculator->label($c['progress']['status']),
        ], $open);

        $events = LearningHistory::query()->where('user_id', $user->getKey())->whereIn('class_id', array_column($courses, 'class_id'))->latest('id')->limit($historyLimit)->get();
        $titles = [
            'material' => DB::table('learning_materials')->whereIn('id', $events->where('subject_type', 'material')->pluck('subject_id'))->pluck('title', 'id'),
            'quiz' => DB::table('quizzes')->whereIn('id', $events->where('subject_type', 'quiz')->pluck('subject_id'))->pluck('title', 'id'),
            'assignment' => DB::table('assignments')->whereIn('id', $events->where('subject_type', 'assignment')->pluck('subject_id'))->pluck('title', 'id'),
        ];
        $classes = collect($courses)->pluck('course_title', 'class_id');

        $history = $events->map(fn (LearningHistory $h): array => [
            'event' => $h->event,
            'subject' => $h->subject_type === null ? null : ($titles[$h->subject_type][$h->subject_id] ?? null),
            'course_title' => $classes[$h->class_id] ?? '',
            'at' => $h->created_at->toIso8601String(),
        ])->values()->all();

        return ['courses' => $courses, 'history' => $history];
    }
}
