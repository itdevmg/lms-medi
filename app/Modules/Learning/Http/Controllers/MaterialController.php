<?php

declare(strict_types=1);

namespace App\Modules\Learning\Http\Controllers;

use App\Modules\Course\Services\CourseService;
use App\Modules\Learning\Enums\MaterialType;
use App\Modules\Learning\Http\Requests\SaveMaterialRequest;
use App\Modules\Learning\Services\LessonService;
use App\Modules\Learning\Services\MaterialService;
use App\Modules\Learning\Services\OutlineService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class MaterialController extends ContentController
{
    public function __construct(
        CourseService $courses,
        private readonly MaterialService $materials,
        private readonly LessonService $lessons,
        private readonly OutlineService $outline,
    ) {
        parent::__construct($courses);
    }

    public function store(SaveMaterialRequest $request, int $lesson): RedirectResponse
    {
        $parent = $this->lessons->find($lesson);
        $classId = $request->validated('class_id');
        $this->authorizeItem($parent->courseModule->course_id, filled($classId) ? (int) $classId : null);
        $this->materials->create($parent->id, $request->safe()->except('file'), $request->file('file'), $request->user());

        return to_route('learning.lessons.show', $parent->id)->with('success', 'Materi ditambahkan.');
    }

    public function edit(int $id): Response
    {
        $material = $this->materials->find($id);
        $this->authorizeItem($material->lesson->courseModule->course_id, $material->class_id);

        return Inertia::render('Learning/Material/Edit', [
            'material' => $this->outline->material($material, true),
            'types' => MaterialType::options(),
            'limits' => $this->materials->uploadLimits(),
        ]);
    }

    public function update(SaveMaterialRequest $request, int $id): RedirectResponse
    {
        $material = $this->materials->find($id);
        $this->authorizeItem($material->lesson->courseModule->course_id, $material->class_id);
        $this->materials->update($material, $request->safe()->except('file'), $request->file('file'), $request->user());

        return to_route('learning.lessons.show', $material->lesson_id)->with('success', 'Materi diperbarui.');
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $material = $this->materials->find($id);
        $this->authorizeItem($material->lesson->courseModule->course_id, $material->class_id);
        $this->materials->delete($material, $request->user());

        return to_route('learning.lessons.show', $material->lesson_id)->with('delete', 'Materi dihapus.');
    }
}
