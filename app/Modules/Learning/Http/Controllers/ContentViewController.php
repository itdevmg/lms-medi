<?php

declare(strict_types=1);

namespace App\Modules\Learning\Http\Controllers;

use App\Modules\Course\Services\CourseService;
use App\Modules\Learning\Services\ContentVisibility;
use App\Modules\Learning\Services\LessonService;
use App\Modules\Learning\Services\MaterialService;
use App\Modules\Learning\Services\OutlineService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Halaman baca lesson dan materi (outline course ada di OutlineController). Pengelola melihat semuanya; pembaca lain
 * hanya rantai yang sudah diterbitkan, dan materi lokal hanya dari class yang boleh dilihatnya (OutlineService).
 */
final class ContentViewController extends ContentController
{
    public function __construct(
        CourseService $courses,
        private readonly OutlineService $outline,
        private readonly LessonService $lessons,
        private readonly MaterialService $materials,
        private readonly ContentVisibility $visibility,
    ) {
        parent::__construct($courses);
    }

    public function lesson(Request $request, int $id): Response
    {
        $lesson = $this->lessons->find($id);
        $courseId = $this->lessons->courseIdOf($lesson);
        $manage = $this->authorizeView($courseId);
        $this->guardSequential($manage, $lesson);
        $course = $this->courses->find($courseId);

        $page = $this->outline->lesson($lesson, $manage, $this->visibility->classIdsFor($request->user(), $course));
        $page['materials'] = array_map(
            fn (array $m): array => $m + ['can_edit' => $this->canEditItem($course, $m['class_id'] === '' ? null : (int) $m['class_id'])],
            $page['materials'],
        );

        return Inertia::render('Learning/Lesson/Show', [
            'lesson' => $page,
            'can_manage' => Gate::allows('manageCore', $course),
            'can_add_material' => Gate::allows('manageCore', $course) || $this->visibility->manageableClassOptions($request->user(), $course) !== [],
        ]);
    }

    public function material(Request $request, int $id): Response
    {
        $material = $this->materials->find($id);
        $courseId = $this->materials->courseIdOf($material);
        $manage = $this->authorizeView($courseId);
        $this->guardSequential($manage, $material);
        $course = $this->courses->find($courseId);

        return Inertia::render('Learning/Material/Show', [
            'material' => $this->outline->material($material, $manage, $this->visibility->classIdsFor($request->user(), $course)),
            'can_manage' => $this->canEditItem($course, $material->class_id),
        ]);
    }
}
