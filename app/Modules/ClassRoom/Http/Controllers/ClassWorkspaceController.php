<?php

declare(strict_types=1);

namespace App\Modules\ClassRoom\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\ClassRoom\Models\ClassRoom;
use App\Modules\ClassRoom\Services\ClassActivityCounts;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** Ruang kerja satu class untuk pengelola (admin class/pengampu): ringkasan + pintu ke peserta, tugas, quiz, nilai, progres. */
final class ClassWorkspaceController extends Controller
{
    public function __construct(
        private readonly ClassActivityCounts $counts,
    ) {}

    public function __invoke(int $id): Response
    {
        $class = ClassRoom::query()->with(['course:id,code,title', 'branch:id,name', 'instructors:id,name', 'semester:id,name,academic_year_id', 'semester.academicYear:id,name'])->findOrFail($id);
        Gate::authorize('manage', $class);

        return Inertia::render('ClassRoom/Workspace', [
            'class' => [
                'id' => $class->id, 'name' => $class->name, 'course_id' => $class->course_id,
                'course' => "{$class->course->code} — {$class->course->title}",
                'branch' => $class->branch?->name,
                'period' => $class->semester === null ? null : "{$class->semester->name} {$class->semester->academicYear->name}",
                'instructors' => $class->instructors->pluck('name')->all(),
            ],
            'counts' => $this->counts->forClasses([$class->id])[$class->id],
        ]);
    }
}
