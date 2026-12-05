<?php

declare(strict_types=1);

namespace App\Modules\Learning\Http\Controllers;

use App\Modules\Course\Services\CourseService;
use App\Modules\Learning\Http\Requests\SaveLessonRequest;
use App\Modules\Learning\Services\LessonService;
use App\Modules\Learning\Services\ModuleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class LessonController extends ContentController
{
    public function __construct(
        CourseService $courses,
        private readonly LessonService $lessons,
        private readonly ModuleService $modules,
    ) {
        parent::__construct($courses);
    }

    public function create(int $module): Response
    {
        $parent = $this->modules->find($module);
        $this->authorizeCore($parent->course_id);

        return Inertia::render('Learning/Lesson/Create', ['module_id' => $parent->id, 'course_id' => $parent->course_id]);
    }

    public function store(SaveLessonRequest $request, int $module): RedirectResponse
    {
        $parent = $this->modules->find($module);
        $this->authorizeCore($parent->course_id);
        $this->lessons->create($parent->id, $request->validated(), $request->user());

        return to_route('learning.outline', $parent->course_id)->with('success', 'Lesson ditambahkan.');
    }

    public function edit(int $id): Response
    {
        $lesson = $this->lessons->find($id);
        $this->authorizeCore($lesson->courseModule->course_id);

        return Inertia::render('Learning/Lesson/Edit', [
            'item' => ['id' => $lesson->id, 'course_id' => $lesson->courseModule->course_id, 'title' => $lesson->title],
        ]);
    }

    public function update(SaveLessonRequest $request, int $id): RedirectResponse
    {
        $lesson = $this->lessons->find($id);
        $this->authorizeCore($lesson->courseModule->course_id);
        $this->lessons->update($lesson, $request->validated(), $request->user());

        return to_route('learning.outline', $lesson->courseModule->course_id)->with('success', 'Lesson diperbarui.');
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $lesson = $this->lessons->find($id);
        $this->authorizeCore($lesson->courseModule->course_id);
        $this->lessons->delete($lesson, $request->user());

        return to_route('learning.outline', $lesson->courseModule->course_id)->with('delete', 'Lesson dihapus.');
    }
}
