<?php

declare(strict_types=1);

namespace App\Modules\Course\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Course\Enums\CourseStatus;
use App\Modules\Course\Services\CourseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Peralihan status course; aturan peralihan ada di CourseStatus & CourseService. */
final class CourseStatusController extends Controller
{
    public function __construct(
        private readonly CourseService $courses,
    ) {}

    public function publish(Request $request, int $id): RedirectResponse
    {
        return $this->moveTo($request, $id, CourseStatus::Published, 'Course dipublikasikan.');
    }

    public function archive(Request $request, int $id): RedirectResponse
    {
        return $this->moveTo($request, $id, CourseStatus::Archived, 'Course diarsipkan.');
    }

    public function restore(Request $request, int $id): RedirectResponse
    {
        return $this->moveTo($request, $id, CourseStatus::Draft, 'Course dikembalikan ke Draft.');
    }

    private function moveTo(Request $request, int $id, CourseStatus $to, string $message): RedirectResponse
    {
        $this->courses->transition($id, $to, $request->user());

        return back()->with('success', $message);
    }
}
