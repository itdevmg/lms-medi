<?php

declare(strict_types=1);

namespace App\Modules\Learning\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Course\Models\Course;
use App\Modules\Course\Services\CourseService;
use App\Modules\Learning\Models\LearningMaterial;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Learning\Services\SequentialAccess;
use Illuminate\Support\Facades\Gate;

/**
 * Dasar controller konten: setiap aksi diotorisasi terhadap course pemilik item (Anti-IDOR).
 * Materi inti dan struktur diotorisasi lewat `manageCore` (template pusat hanya untuk pengelola pusat);
 * materi lokal milik satu class lewat `manageLocalContent`.
 */
abstract class ContentController extends Controller
{
    public function __construct(
        protected readonly CourseService $courses,
    ) {}

    /** Struktur (modul, lesson) dan materi inti. */
    protected function authorizeCore(int $courseId): void
    {
        Gate::authorize('manageCore', $this->courses->find($courseId));
    }

    /** Aksi pada satu materi: lokal → pengampu class itu; inti → pengelola inti. */
    protected function authorizeItem(int $courseId, ?int $classId): void
    {
        $course = $this->courses->find($courseId);

        $classId === null
            ? Gate::authorize('manageCore', $course)
            : Gate::authorize('manageLocalContent', [$course, $classId]);
    }

    protected function canEditItem(Course $course, ?int $classId): bool
    {
        return $classId === null
            ? Gate::allows('manageCore', $course)
            : Gate::allows('manageLocalContent', [$course, $classId]);
    }

    /** Akses berurutan: peserta tidak dapat membuka materi/lesson pada Week yang masih terkunci (pengelola dikecualikan). */
    protected function guardSequential(bool $manage, LearningMaterial|Lesson $item): void
    {
        if ($manage) {
            return;
        }

        $user = request()->user();
        $locked = $item instanceof LearningMaterial ? app(SequentialAccess::class)->materialLocked($user, $item) : app(SequentialAccess::class)->lessonLocked($user, $item);
        abort_if($locked, 403, 'Materi ini terkunci: selesaikan materi Week sebelumnya dahulu.');
    }

    /** Mengembalikan apakah pembaca boleh melihat item yang belum diterbitkan (pengelola). */
    protected function authorizeView(int $courseId): bool
    {
        $course = $this->courses->find($courseId);
        Gate::authorize('viewContent', $course);

        return Gate::allows('manageContent', $course);
    }
}
