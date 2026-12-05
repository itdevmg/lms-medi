<?php

declare(strict_types=1);

namespace App\Modules\Grading\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\ClassRoom\Models\ClassRoom;
use App\Modules\ClassRoom\Services\ClassRoomService;
use App\Modules\Grading\Http\Requests\UpdateWeightsRequest;
use App\Modules\Grading\Models\GradeItem;
use App\Modules\Grading\Services\GradebookService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** Gradebook per class untuk pengelola class (admin class/pengampu): bobot, penerbitan, dan tabel nilai. */
final class GradebookController extends Controller
{
    public function __construct(
        private readonly GradebookService $gradebook,
        private readonly ClassRoomService $classes,
    ) {}

    public function index(Request $request): Response
    {
        return Inertia::render('Grading/Gradebook/Index', ['classes' => $this->classes->manageableOptions($request->user())]);
    }

    public function show(int $class): Response
    {
        $model = $this->managed($class);
        $this->gradebook->ensureItems($model);

        return Inertia::render('Grading/Gradebook/Show', [
            'class' => ['id' => $model->id, 'label' => "{$model->course->code} — {$model->name}"],
            'book' => $this->gradebook->show($model),
        ]);
    }

    public function weights(UpdateWeightsRequest $request, int $class): RedirectResponse
    {
        $this->gradebook->updateWeights($this->managed($class), array_map('floatval', $request->validated('weights')), $request->user());

        return back()->with('success', 'Bobot disimpan.');
    }

    public function publish(Request $request, int $item): RedirectResponse
    {
        $model = GradeItem::query()->findOrFail($item);
        Gate::authorize('manage', ClassRoom::query()->findOrFail($model->class_id));
        $published = $request->boolean('published');
        $this->gradebook->setPublished($model, $published, $request->user());

        return back()->with('success', $published ? 'Nilai diterbitkan ke peserta.' : 'Nilai ditarik dari peserta.');
    }

    private function managed(int $classId): ClassRoom
    {
        $class = ClassRoom::query()->with('course:id,code,title')->findOrFail($classId);
        Gate::authorize('manage', $class);

        return $class;
    }
}
