<?php

declare(strict_types=1);

namespace App\Modules\Progress\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\ClassRoom\Models\ClassRoom;
use App\Modules\ClassRoom\Services\ClassRoomService;
use App\Modules\Progress\Services\ProgressReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** Rekap progress per class untuk pengelola class (admin class/pengampu). */
final class ProgressController extends Controller
{
    public function __construct(
        private readonly ProgressReport $report,
        private readonly ClassRoomService $classes,
    ) {}

    public function index(Request $request): Response
    {
        return Inertia::render('Progress/Index', ['classes' => $this->classes->manageableOptions($request->user())]);
    }

    public function show(int $class): Response
    {
        $model = ClassRoom::query()->with('course:id,code,title')->findOrFail($class);
        Gate::authorize('manage', $model);

        return Inertia::render('Progress/Show', ['class' => ['id' => $model->id, 'label' => "{$model->course->code} — {$model->name}"]] + $this->report->forClass($model));
    }
}
