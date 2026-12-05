<?php

declare(strict_types=1);

namespace App\Modules\Learning\Http\Controllers;

use App\Modules\Course\Services\CourseService;
use App\Modules\Learning\Services\ContentVisibility;
use App\Modules\Learning\Services\OutlineService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

final class OutlineController extends ContentController
{
    public function __construct(
        CourseService $courses,
        private readonly OutlineService $outline,
        private readonly ContentVisibility $visibility,
    ) {
        parent::__construct($courses);
    }

    public function show(Request $request, int $course): Response
    {
        $model = $this->courses->find($course);
        $manage = $this->authorizeView($course);

        return Inertia::render('Learning/Outline/Show', [
            'course' => $this->courses->show($course),
            'modules' => $this->outline->outline($model, $manage, $this->visibility->classIdsFor($request->user(), $model)),
            'can_manage' => Gate::allows('manageCore', $model),
        ]);
    }
}
