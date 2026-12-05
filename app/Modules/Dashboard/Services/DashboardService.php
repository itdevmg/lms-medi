<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Services;

use App\Models\User;
use App\Modules\Assignment\Models\Assignment;
use App\Modules\Attempt\Services\QuizPassing;
use App\Modules\ClassRoom\Models\ClassRoom;
use App\Modules\ClassRoom\Services\ClassActivityCounts;
use App\Modules\ClassRoom\Services\ClassRoomService;
use App\Modules\Course\Models\Course;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Enrollment\Services\EnrollmentAccess;
use App\Modules\Learner\Services\CoursePlayerService;
use App\Modules\Quiz\Models\Quiz;
use App\Modules\Submission\Services\SubmissionDone;

/**
 * Beranda per peran (query murni, CQS): peserta melihat "lanjutkan belajar" dan tenggat terdekat; pengelola class
 * melihat kotak "perlu tindakan" (tugas dan esai belum dinilai); Super Admin juga melihat total sistem.
 */
final class DashboardService
{
    private const DEADLINE_LIMIT = 6;

    public function __construct(
        private readonly CoursePlayerService $player,
        private readonly EnrollmentAccess $access,
        private readonly SubmissionDone $submissionDone,
        private readonly QuizPassing $passing,
        private readonly ClassRoomService $classes,
        private readonly ClassActivityCounts $counts,
    ) {}

    /** @return array<string, mixed> */
    public function forUser(User $user): array
    {
        return [
            'learner' => $user->can('learner.view') ? $this->learner($user) : null,
            'inbox' => $this->inbox($user),
            'system' => $user->hasRole('super_admin') ? $this->system() : null,
        ];
    }

    /**
     * @return array{continue: list<array<string, mixed>>, deadlines: list<array<string, mixed>>}
     */
    private function learner(User $user): array
    {
        $continue = [];
        foreach ($this->player->myCourses($user) as $course) {
            if ($course['can_open'] && $course['progress'] !== null) {
                $continue[] = ['class_id' => $course['class_id'], 'course_title' => $course['course_title'], 'class_name' => $course['class_name'], 'progress' => $course['progress']];
            }
        }
        // Yang belum selesai lebih dulu.
        usort($continue, fn (array $a, array $b): int => ($a['progress']['status'] === 'completed') <=> ($b['progress']['status'] === 'completed'));

        return ['continue' => array_slice($continue, 0, 4), 'deadlines' => $this->deadlines($user)];
    }

    /**
     * Tugas dan quiz yang belum selesai dengan tenggat/penutupan terdekat (yang sudah lewat tetap tampil agar tidak terlupa).
     *
     * @return list<array<string, mixed>>
     */
    private function deadlines(User $user): array
    {
        $classIds = array_values(array_map(fn ($id): int => (int) $id, $this->access->workableClassIds($user)));
        if ($classIds === []) {
            return [];
        }

        $assignments = Assignment::query()->where('is_published', true)->whereIn('class_id', $classIds)->whereNotNull('due_at')->with(['classRoom:id,course_id', 'classRoom.course:id,title'])->get();
        $doneAssignments = $this->submissionDone->doneAssignmentIds($user->getKey(), array_values($assignments->pluck('id')->map(fn ($id): int => (int) $id)->all()));
        $quizzes = Quiz::query()->where('is_published', true)->whereIn('class_id', $classIds)->whereNotNull('available_until')->where('available_until', '>', now())->with(['classRoom:id,course_id', 'classRoom.course:id,title'])->get();
        $passed = $this->passing->passedQuizIds($user->getKey(), array_values($quizzes->pluck('id')->map(fn ($id): int => (int) $id)->all()));

        $items = [];
        foreach ($assignments as $a) {
            if (! isset($doneAssignments[$a->id])) {
                $items[] = ['kind' => 'assignment', 'id' => $a->id, 'title' => $a->title, 'course_title' => $a->classRoom->course->title, 'due_at' => $a->due_at?->toIso8601String(), 'overdue' => $a->isPastDue(), 'href' => "/my/assignments/{$a->id}"];
            }
        }
        foreach ($quizzes as $q) {
            if (! isset($passed[$q->id])) {
                $items[] = ['kind' => 'quiz', 'id' => $q->id, 'title' => $q->title, 'course_title' => $q->classRoom->course->title, 'due_at' => $q->available_until?->toIso8601String(), 'overdue' => false, 'href' => "/my/classes/{$q->class_id}?item=quiz:{$q->id}"];
            }
        }
        usort($items, fn (array $a, array $b): int => strcmp((string) $a['due_at'], (string) $b['due_at']));

        return array_slice($items, 0, self::DEADLINE_LIMIT);
    }

    /**
     * Pekerjaan pengelola yang menunggu, per class (hanya class yang punya hal tertunda).
     *
     * @return array{totals: array{to_grade: int, essays: int}, classes: list<array<string, mixed>>}|null
     */
    private function inbox(User $user): ?array
    {
        if (! $user->can('teaching.view') && ! $user->can('class.update')) {
            return null;
        }

        $options = $this->classes->manageableOptions($user);
        $ids = array_values(array_map(fn (array $o): int => (int) $o['value'], $options));
        $counts = $this->counts->forClasses($ids);
        $totals = ['to_grade' => 0, 'essays' => 0];
        $rows = [];

        foreach ($options as $option) {
            $c = $counts[(int) $option['value']];
            if ($c['to_grade'] + $c['essays'] === 0) {
                continue;
            }
            foreach (array_keys($totals) as $key) {
                $totals[$key] += $c[$key];
            }
            $rows[] = ['class_id' => (int) $option['value'], 'label' => $option['label'], 'to_grade' => $c['to_grade'], 'essays' => $c['essays']];
        }

        return ['totals' => $totals, 'classes' => $rows];
    }

    /** @return array{users: int, courses: int, classes: int, enrollments: int} */
    private function system(): array
    {
        return [
            'users' => User::query()->count(),
            'courses' => Course::query()->count(),
            'classes' => ClassRoom::query()->count(),
            'enrollments' => Enrollment::query()->where('status', 'active')->count(),
        ];
    }
}
