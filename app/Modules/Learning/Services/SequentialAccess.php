<?php

declare(strict_types=1);

namespace App\Modules\Learning\Services;

use App\Models\User;
use App\Modules\Assignment\Models\Assignment;
use App\Modules\ClassRoom\Models\ClassRoom;
use App\Modules\Enrollment\Services\EnrollmentAccess;
use App\Modules\Learning\Models\CourseModule;
use App\Modules\Learning\Models\LearningMaterial;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Quiz\Models\Quiz;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Akses berurutan per Week (peserta): Week berikutnya terkunci sampai SEMUA materi Week sebelumnya ditandai selesai;
 * quiz sebuah Week terkunci sampai semua materi Week itu selesai; tugas ikut terkunci bila Week-nya terkunci.
 * Pengelola tidak dibatasi. Dapat dimatikan lewat `learning.sequential_access`. Query murni (CQS).
 */
final class SequentialAccess
{
    public function __construct(
        private readonly EnrollmentAccess $enrollments,
    ) {}

    public function enabled(): bool
    {
        return (bool) config('learning.sequential_access', true);
    }

    /**
     * Week yang terkunci bagi peserta pada class ini.
     *
     * @return array<int, int> module_id yang terkunci => module_id Week yang menghalangi
     */
    public function lockedModules(ClassRoom $class, User $user): array
    {
        if (! $this->enabled()) {
            return [];
        }

        $byModule = $this->materialsByModule($class);
        $all = array_merge([], ...array_values($byModule));
        $done = DB::table('material_completions')->where('user_id', $user->getKey())->whereIn('material_id', $all)->pluck('material_id')->flip();

        $locked = [];
        $blocker = null;
        foreach ($byModule as $moduleId => $materialIds) {
            if ($blocker !== null) {
                $locked[$moduleId] = $blocker;
            }
            if ($blocker === null && array_filter($materialIds, fn (int $id): bool => ! isset($done[$id])) !== []) {
                $blocker = $moduleId;
            }
        }

        return $locked;
    }

    public function weekMaterialsDone(ClassRoom $class, User $user, int $moduleId): bool
    {
        $ids = $this->materialsByModule($class)[$moduleId] ?? [];

        return $ids === [] || DB::table('material_completions')->where('user_id', $user->getKey())->whereIn('material_id', $ids)->count() === count($ids);
    }

    public function quizLocked(User $user, Quiz $quiz): bool
    {
        return $this->itemLocked($user, $quiz->class_id, $quiz->course_module_id, requireMaterials: true);
    }

    public function assignmentLocked(User $user, Assignment $assignment): bool
    {
        return $this->itemLocked($user, $assignment->class_id, $assignment->course_module_id, requireMaterials: false);
    }

    /** Materi terkunci bila Week-nya terkunci pada SEMUA class peserta untuk course ini (boleh dibuka bila ada class yang membukanya). */
    public function materialLocked(User $user, LearningMaterial $material): bool
    {
        $material->loadMissing('lesson.courseModule');

        return $this->moduleLockedForStudent($user, $material->lesson->courseModule);
    }

    public function lessonLocked(User $user, Lesson $lesson): bool
    {
        $lesson->loadMissing('courseModule');

        return $this->moduleLockedForStudent($user, $lesson->courseModule);
    }

    private function moduleLockedForStudent(User $user, CourseModule $module): bool
    {
        if (! $this->enabled()) {
            return false;
        }

        $classIds = $this->enrollments->activeClassIds($user, $module->course_id);
        if ($classIds === []) {
            return false; // bukan peserta: ditangani Policy
        }

        foreach ($classIds as $classId) {
            $class = ClassRoom::withoutGlobalScopes()->find($classId);
            if ($class !== null && ! isset($this->lockedModules($class, $user)[$module->getKey()])) {
                return false;
            }
        }

        return true;
    }

    private function itemLocked(User $user, int $classId, ?int $moduleId, bool $requireMaterials): bool
    {
        $class = ClassRoom::withoutGlobalScopes()->find($classId);
        if (! $this->enabled() || $moduleId === null || $class === null) {
            return false;
        }

        return isset($this->lockedModules($class, $user)[$moduleId]) || ($requireMaterials && ! $this->weekMaterialsDone($class, $user, $moduleId));
    }

    /**
     * Id materi terbit per Week (urutan Week), termasuk Week tanpa materi.
     *
     * @return array<int, list<int>>
     */
    private function materialsByModule(ClassRoom $class): array
    {
        $result = [];
        $modules = CourseModule::query()->where('course_id', $class->course_id)->where('is_published', true)
            ->with(['lessons' => fn ($q) => $q->where('is_published', true)->orderBy('position')->with(['materials' => fn ($m) => $m
                ->where('is_published', true)
                ->where(fn (Builder $w) => $w->whereNull('class_id')->orWhere('class_id', $class->getKey()))
                ->orderBy('position')])])
            ->orderBy('position')->get();

        foreach ($modules as $module) {
            $result[$module->id] = [];
            foreach ($module->lessons as $lesson) {
                foreach ($lesson->materials as $material) {
                    $result[$module->id][] = $material->id;
                }
            }
        }

        return $result;
    }
}
