<?php

declare(strict_types=1);

namespace App\Modules\Learner\Services;

use App\Models\User;
use App\Modules\Assignment\Models\Assignment;
use App\Modules\Attempt\Services\QuizPassing;
use App\Modules\ClassRoom\Models\ClassRoom;
use App\Modules\Enrollment\Services\EnrollmentListing;
use App\Modules\Learner\Events\MaterialCompleted;
use App\Modules\Learning\Models\CourseModule;
use App\Modules\Learning\Models\LearningMaterial;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Learning\Services\OutlineService;
use App\Modules\Learning\Services\SequentialAccess;
use App\Modules\Progress\Services\ProgressCalculator;
use App\Modules\Quiz\Models\Quiz;
use App\Modules\Submission\Services\SubmissionDone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

/**
 * Pemutar course untuk peserta: susunan per "week" (modul) berisi materi lalu quiz penutup, status selesai,
 * dan progress. Seluruh rumus progress ada di sini (backend), frontend hanya menampilkan.
 * Hak (enrollment aktif pada class) diperiksa di controller.
 */
final class CoursePlayerService
{
    public function __construct(
        private readonly EnrollmentListing $enrollments,
        private readonly OutlineService $outline,
        private readonly ProgressCalculator $calculator,
        private readonly QuizPassing $passing,
        private readonly SubmissionDone $submissionDone,
        private readonly SequentialAccess $sequential,
    ) {}

    /**
     * Daftar course milik peserta beserta progress setiap class aktif.
     *
     * @return array<int, array<string, mixed>>
     */
    public function myCourses(User $user): array
    {
        return array_map(function (array $course) use ($user): array {
            $class = $course['can_open'] ? ClassRoom::query()->whereKey($course['class_id'])->first() : null;
            $course['progress'] = $class === null ? null : $this->build($class, $user)['progress'];

            return $course;
        }, $this->enrollments->mine($user));
    }

    /**
     * @return array{weeks: list<array<string, mixed>>, progress: array{done: int, total: int, percent: int, status: string, new_items: int}, order: list<string>}
     */
    public function build(ClassRoom $class, User $user): array
    {
        $doneMaterials = DB::table('material_completions')->where('user_id', $user->getKey())->pluck('material_id')->flip();
        $quizzes = Quiz::query()->where('class_id', $class->getKey())->where('is_published', true)->orderBy('id')->get();
        // Quiz dianggap selesai bila LULUS (nilai ≥ passing_score); attempt yang belum lulus/menunggu penilaian diberi keterangan.
        $quizIds = array_values($quizzes->pluck('id')->map(fn ($id): int => (int) $id)->all());
        $doneQuizzes = $this->passing->passedQuizIds($user->getKey(), $quizIds);
        $attemptedQuizzes = DB::table('quiz_attempts')->where('user_id', $user->getKey())->where('status', '!=', 'in_progress')->whereIn('quiz_id', $quizIds)->pluck('status', 'quiz_id');

        // Tugas terbit: selesai bila sudah dikumpulkan dan versi terbarunya tidak dikembalikan untuk revisi.
        $assignments = Assignment::query()->where('class_id', $class->getKey())->where('is_published', true)->orderBy('id')->get();
        $assignmentIds = array_values($assignments->pluck('id')->map(fn ($id): int => (int) $id)->all());
        $doneAssignments = $this->submissionDone->doneAssignmentIds($user->getKey(), $assignmentIds);
        $returned = DB::table('assignment_submissions')->where('user_id', $user->getKey())->where('status', 'returned_for_revision')->whereIn('assignment_id', $assignmentIds)->pluck('assignment_id')->flip();

        $lockedModules = $this->sequential->lockedModules($class, $user);
        $blockerNumber = [];
        $weeks = [];
        $number = 0;
        foreach ($this->modules($class) as $module) {
            $items = [];
            foreach ($module->lessons as $lesson) {
                foreach ($lesson->materials as $material) {
                    $items[] = $this->materialItem($lesson, $material, isset($doneMaterials[$material->id]));
                }
            }
            $materialsDone = $items === [] || count(array_filter($items, fn (array $i): bool => $i['done'])) === count($items);
            foreach ($quizzes->where('course_module_id', $module->id) as $quiz) {
                $items[] = $this->quizItem($quiz, isset($doneQuizzes[$quiz->id]), $attemptedQuizzes[$quiz->id] ?? null) + ['needs_materials' => true];
            }
            foreach ($assignments->where('course_module_id', $module->id) as $assignment) {
                $items[] = $this->assignmentItem($assignment, isset($doneAssignments[$assignment->id]), isset($returned[$assignment->id]));
            }

            $blocker = $lockedModules[$module->id] ?? null;
            $items = array_map(fn (array $i): array => $this->withLock($i, $blocker !== null, $blocker === null ? null : ($blockerNumber[$blocker] ?? null), ($i['needs_materials'] ?? false) && ! $materialsDone), $items);

            $blockerNumber[$module->id] = $number + 1;
            $weeks[] = $this->week(++$number, $module->id, $module->title, $items);
        }

        $loose = $quizzes->whereNull('course_module_id')->map(fn (Quiz $q): array => $this->quizItem($q, isset($doneQuizzes[$q->id]), $attemptedQuizzes[$q->id] ?? null))->all();
        $looseAssignments = array_values($assignments->whereNull('course_module_id')->map(fn (Assignment $a): array => $this->assignmentItem($a, isset($doneAssignments[$a->id]), isset($returned[$a->id])))->all());
        $loose = array_map(fn (array $i): array => $this->withLock($i, false, null, false), array_merge(array_values($loose), $looseAssignments));
        if ($loose !== []) {
            $weeks[] = $this->week(null, 0, 'Tugas & quiz', $loose);
        }

        $all = array_merge(...array_map(fn (array $w): array => $w['items'], $weeks ?: [['items' => []]]));
        $done = count(array_filter($all, fn (array $i): bool => $i['done']));

        // Status selesai bersifat tetap: materi/tugas baru yang ditambahkan kemudian tidak mencabutnya (hanya persen & item baru yang berubah).
        $sticky = DB::table('learning_histories')->where('user_id', $user->getKey())->where('class_id', $class->getKey())->where('event', 'course_completed')->exists();

        return [
            'weeks' => $weeks,
            'progress' => ['done' => $done, 'total' => count($all), 'percent' => $this->calculator->percent($done, count($all)), 'status' => $this->calculator->status($done, count($all), $sticky), 'new_items' => $sticky ? max(count($all) - $done, 0) : 0],
            'order' => array_column($all, 'key'),
        ];
    }

    /**
     * Isi materi yang sedang dibuka. 404 bila materi bukan bagian course class ini atau tidak terlihat bagi peserta.
     *
     * @return array<string, mixed>
     */
    public function material(ClassRoom $class, int $materialId): array
    {
        $material = LearningMaterial::query()->with(['lesson.courseModule:id,course_id,title,is_published'])->findOrFail($materialId);
        $payload = $this->outline->material($material, false, [$class->getKey()]);
        throw_if($payload['course_id'] !== $class->course_id, new ModelNotFoundException);

        return $payload;
    }

    /** Menandai materi selesai (idempoten). Hanya untuk materi yang terlihat pada class ini. */
    public function complete(ClassRoom $class, int $materialId, User $user): void
    {
        $this->material($class, $materialId);

        $inserted = DB::table('material_completions')->insertOrIgnore([
            'user_id' => $user->getKey(), 'material_id' => $materialId, 'completed_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);

        // Hanya penyelesaian pertama yang tercatat di riwayat (idempoten terhadap klik ganda).
        if ($inserted > 0) {
            event(new MaterialCompleted($user->getKey(), $class->getKey(), $materialId));
        }
    }

    /**
     * Id materi dan quiz yang terlihat bagi peserta class ini (penyebut progress), tanpa status selesai per peserta.
     *
     * @return array{materials: list<int>, quizzes: list<int>, assignments: list<int>}
     */
    public function visibleItems(ClassRoom $class): array
    {
        $materials = [];
        foreach ($this->modules($class) as $module) {
            foreach ($module->lessons as $lesson) {
                foreach ($lesson->materials as $material) {
                    $materials[] = $material->id;
                }
            }
        }
        $quizzes = Quiz::query()->where('class_id', $class->getKey())->where('is_published', true)->pluck('id')->map(fn ($id): int => (int) $id)->values()->all();
        $quizzes = array_values($quizzes);

        $assignments = array_values(Assignment::query()->where('class_id', $class->getKey())->where('is_published', true)->pluck('id')->map(fn ($id): int => (int) $id)->all());

        return ['materials' => $materials, 'quizzes' => $quizzes, 'assignments' => $assignments];
    }

    /** @return iterable<int, CourseModule> */
    private function modules(ClassRoom $class): iterable
    {
        return CourseModule::query()
            ->where('course_id', $class->course_id)
            ->where('is_published', true)
            ->with(['lessons' => fn ($q) => $q->where('is_published', true)->orderBy('position')->with(['materials' => fn ($m) => $m
                ->where('is_published', true)
                ->where(fn (Builder $w) => $w->whereNull('class_id')->orWhere('class_id', $class->getKey()))
                ->orderBy('position')])])
            ->orderBy('position')
            ->get();
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return array<string, mixed>
     */
    private function week(?int $number, int $id, string $title, array $items): array
    {
        return [
            'id' => $id,
            'number' => $number,
            'title' => $title,
            'items' => $items,
            'done' => count(array_filter($items, fn (array $i): bool => $i['done'])),
            'total' => count($items),
        ];
    }

    /** @return array<string, mixed> */
    private function materialItem(Lesson $lesson, LearningMaterial $material, bool $done): array
    {
        return ['key' => "material:{$material->id}", 'kind' => 'material', 'id' => $material->id, 'title' => $material->title, 'type' => $material->type->value, 'type_label' => $material->type->label(), 'group' => $lesson->title, 'done' => $done];
    }

    /**
     * Penanda kunci (akses berurutan): item pada Week terkunci, atau quiz yang materi Week-nya belum selesai.
     *
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function withLock(array $item, bool $weekLocked, ?int $blockerWeek, bool $materialsPending): array
    {
        unset($item['needs_materials']);
        $reason = match (true) {
            $weekLocked => $blockerWeek === null ? 'Selesaikan Week sebelumnya dahulu.' : "Selesaikan materi Week {$blockerWeek} dahulu.",
            $materialsPending => 'Selesaikan semua materi Week ini dahulu.',
            default => null,
        };

        return $item + ['locked' => $reason !== null, 'lock_reason' => $reason];
    }

    /** @return array<string, mixed> */
    private function assignmentItem(Assignment $assignment, bool $done, bool $returned): array
    {
        return ['key' => "assignment:{$assignment->id}", 'kind' => 'assignment', 'id' => $assignment->id, 'title' => $assignment->title, 'type' => 'assignment', 'type_label' => 'Tugas', 'group' => $returned ? 'Perlu revisi' : null, 'done' => $done];
    }

    /** @return array<string, mixed> */
    private function quizItem(Quiz $quiz, bool $done, ?string $attemptStatus = null): array
    {
        $note = match (true) {
            $done => null,
            $attemptStatus === 'needs_review' => 'Menunggu penilaian',
            $attemptStatus !== null => 'Belum lulus',
            default => null,
        };

        return ['key' => "quiz:{$quiz->id}", 'kind' => 'quiz', 'id' => $quiz->id, 'title' => $quiz->title, 'type' => 'quiz', 'type_label' => 'Quiz', 'group' => $note, 'done' => $done];
    }
}
