<?php

declare(strict_types=1);

namespace App\Modules\Attempt\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Attempt\Models\QuizAttempt;
use App\Modules\Attempt\Services\QuizAttemptService;
use App\Modules\Enrollment\Services\EnrollmentAccess;
use App\Modules\Quiz\Models\Quiz;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Alat operasional ujian untuk pengelola class: tambah waktu attempt berjalan, beri jatah attempt tambahan. */
final class AttemptOperationsController extends Controller
{
    public function __construct(
        private readonly QuizAttemptService $attempts,
    ) {}

    public function extend(Request $request, int $id): RedirectResponse
    {
        $attempt = QuizAttempt::query()->with('quiz.classRoom')->findOrFail($id);
        Gate::authorize('manage', $attempt->quiz);
        $minutes = (int) $request->validate(['minutes' => ['required', 'integer', 'between:1,240']])['minutes'];

        $this->attempts->extendTime($attempt, $minutes, $request->user());

        return back()->with('success', "Waktu ditambah {$minutes} menit.");
    }

    public function extraAttempt(Request $request, int $quiz): RedirectResponse
    {
        $model = Quiz::query()->with('classRoom')->findOrFail($quiz);
        Gate::authorize('manage', $model);
        $student = User::query()->findOrFail((int) $request->validate(['user_id' => ['required', 'integer']])['user_id']);
        abort_unless(app(EnrollmentAccess::class)->isActiveInClass($student, $model->class_id), 422, 'Peserta bukan peserta aktif class ini.');

        $this->attempts->grantExtraAttempt($model, $student, $request->user());

        return back()->with('success', 'Attempt tambahan diberikan.');
    }
}
