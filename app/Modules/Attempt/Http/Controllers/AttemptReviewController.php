<?php

declare(strict_types=1);

namespace App\Modules\Attempt\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Attempt\Services\AttemptQuery;
use App\Modules\Quiz\Models\Quiz;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** Daftar attempt satu quiz untuk pengelola class (penilaian & nilai: M7). */
final class AttemptReviewController extends Controller
{
    public function __construct(
        private readonly AttemptQuery $query,
    ) {}

    public function __invoke(Request $request, int $id): Response
    {
        $quiz = Quiz::query()->with(['classRoom:id,name,course_id', 'classRoom.course:id,code'])->findOrFail($id);
        Gate::authorize('manage', $quiz);

        return Inertia::render('Attempt/Review/Index', [
            'quiz' => ['id' => $quiz->id, 'title' => $quiz->title, 'class_label' => "{$quiz->classRoom->course->code} — {$quiz->classRoom->name}"],
            'items' => $this->query->forReview($quiz, (int) $request->query('per_page', 20)),
        ]);
    }
}
