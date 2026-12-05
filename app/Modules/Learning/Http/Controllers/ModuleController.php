<?php

declare(strict_types=1);

namespace App\Modules\Learning\Http\Controllers;

use App\Modules\Course\Services\CourseService;
use App\Modules\Learning\Http\Requests\SaveModuleRequest;
use App\Modules\Learning\Services\ModuleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class ModuleController extends ContentController
{
    public function __construct(
        CourseService $courses,
        private readonly ModuleService $modules,
    ) {
        parent::__construct($courses);
    }

    public function create(int $course): Response
    {
        $this->authorizeCore($course);

        return Inertia::render('Learning/Module/Create', ['course_id' => $course]);
    }

    public function store(SaveModuleRequest $request, int $course): RedirectResponse
    {
        $this->authorizeCore($course);
        $this->modules->create($course, $request->validated(), $request->user());

        return to_route('learning.outline', $course)->with('success', 'Modul ditambahkan.');
    }

    public function edit(int $id): Response
    {
        $module = $this->modules->find($id);
        $this->authorizeCore($module->course_id);

        return Inertia::render('Learning/Module/Edit', [
            'item' => ['id' => $module->id, 'course_id' => $module->course_id, 'title' => $module->title, 'description' => $module->description ?? ''],
        ]);
    }

    public function update(SaveModuleRequest $request, int $id): RedirectResponse
    {
        $module = $this->modules->find($id);
        $this->authorizeCore($module->course_id);
        $this->modules->update($module, $request->validated(), $request->user());

        return to_route('learning.outline', $module->course_id)->with('success', 'Modul diperbarui.');
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $module = $this->modules->find($id);
        $this->authorizeCore($module->course_id);
        $this->modules->delete($module, $request->user());

        return to_route('learning.outline', $module->course_id)->with('delete', 'Modul dihapus.');
    }
}
