<?php

declare(strict_types=1);

namespace App\Modules\Learning\Policies;

use App\Models\User;
use App\Modules\ClassRoom\Services\ClassRoomService;
use App\Modules\Course\Models\Course;
use App\Modules\Enrollment\Services\EnrollmentAccess;

/**
 * Hak atas konten sebuah course. Super Admin lolos lewat Gate::before.
 * - manageCore / manageLocalContent (M4b): materi inti vs materi lokal per class.
 * - manageContent: pemegang `learning.manage` yang mengampu class course itu (atau `learning.manage_all`).
 * - viewContent: pengelola, atau peserta dengan enrollment AKTIF pada class course itu (gerbang akses M5).
 */
final class CourseContentPolicy
{
    public function __construct(
        private readonly ClassRoomService $classes,
        private readonly EnrollmentAccess $enrollments,
    ) {}

    public function manageContent(User $actor, Course $course): bool
    {
        if (! $actor->can('learning.manage')) {
            return false;
        }

        return $actor->can('learning.manage_all') || $this->classes->isInstructorOfCourse($actor, $course->getKey());
    }

    /**
     * Struktur dan materi INTI course. Pada template pusat (M4b) hanya pengelola pusat — pemegang `course.template`
     * atau `learning.manage_all`; dosen cabang tidak dapat mengubah materi inti template. Course biasa: seperti manageContent.
     */
    public function manageCore(User $actor, Course $course): bool
    {
        if ($course->is_template) {
            return $actor->can('course.template') || $actor->can('learning.manage_all');
        }

        return $this->manageContent($actor, $course);
    }

    /** Materi LOKAL milik satu class: pengampu class itu (atau `learning.manage_all`). */
    public function manageLocalContent(User $actor, Course $course, int $classId): bool
    {
        if (! $actor->can('learning.manage')) {
            return false;
        }

        return $actor->can('learning.manage_all') || $this->classes->isInstructorOfClass($actor, $classId, $course->getKey());
    }

    public function viewContent(User $actor, Course $course): bool
    {
        return $this->manageContent($actor, $course)
            || $this->enrollments->hasActiveAccess($actor, $course->getKey());
    }
}
