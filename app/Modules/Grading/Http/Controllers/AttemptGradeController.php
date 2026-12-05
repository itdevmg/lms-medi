<?php

declare(strict_types=1);

namespace App\Modules\Grading\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Attempt\Models\QuizAttempt;
use App\Modules\Grading\Http\Requests\GradeEssaysRequest;
use App\Modules\Grading\Services\AttemptReviewQuery;
use App\Modules\Grading\Services\GradingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** Memeriksa attempt (jawaban + kunci) dan menilai esai secara manual. Hanya untuk pengelola class quiz itu. */
final class AttemptGradeController extends Controller
{
    public function __construct(
        private readonly GradingService $grading,
        private readonly AttemptReviewQuery $review,
    ) {}

    public function show(int $id): Response
    {
        return Inertia::render('Grading/Attempt/Show', ['attempt' => $this->review->show($this->find($id))]);
    }

    public function update(GradeEssaysRequest $request, int $id): RedirectResponse
    {
        $this->grading->gradeEssays($this->find($id), $request->validated('grades'), $request->user());

        return back()->with('success', 'Penilaian esai tersimpan.');
    }

    private function find(int $id): QuizAttempt
    {
        $attempt = QuizAttempt::query()->with(['quiz.classRoom', 'user:id,name,email'])->findOrFail($id);
        Gate::authorize('manage', $attempt->quiz);

        return $attempt;
    }
}
