<?php

declare(strict_types=1);

namespace App\Modules\Learning\Http\Controllers;

use App\Modules\Course\Services\CourseService;
use App\Modules\Learning\Enums\MaterialType;
use App\Modules\Learning\Services\ContentVisibility;
use App\Modules\Learning\Services\LessonService;
use App\Modules\Learning\Services\MaterialService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Form materi baru. Pengguna boleh menambah materi INTI (pengelola inti) dan/atau materi LOKAL pada class yang
 * dikelolanya; bila tidak punya keduanya, ditolak.
 */
final class MaterialCreateController extends ContentController
{
    public function __construct(
        CourseService $courses,
        private readonly LessonService $lessons,
        private readonly MaterialService $materials,
        private readonly ContentVisibility $visibility,
    ) {
        parent::__construct($courses);
    }

    public function __invoke(Request $request, int $lesson): Response
    {
        $parent = $this->lessons->find($lesson);
        $course = $this->courses->find($parent->courseModule->course_id);

        $canCore = Gate::allows('manageCore', $course);
        $classes = $this->visibility->manageableClassOptions($request->user(), $course);
        abort_unless($canCore || $classes !== [], 403);

        return Inertia::render('Learning/Material/Create', [
            'lesson_id' => $parent->id,
            'types' => MaterialType::options(),
            'limits' => $this->materials->uploadLimits(),
            'classes' => $classes,
            'can_core' => $canCore,
        ]);
    }
}
