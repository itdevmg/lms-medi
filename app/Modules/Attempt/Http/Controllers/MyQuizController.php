<?php

declare(strict_types=1);

namespace App\Modules\Attempt\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Attempt\Services\AttemptQuery;
use App\Modules\Attempt\Services\QuizAttemptService;
use App\Modules\Learning\Services\SequentialAccess;
use App\Modules\Quiz\Models\Quiz;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Halaman peserta (mobile-first): daftar quiz, aturan + riwayat attempt sendiri, dan memulai/melanjutkan attempt. */
final class MyQuizController extends Controller
{
    public function __construct(
        private readonly AttemptQuery $query,
        private readonly QuizAttemptService $attempts,
    ) {}

    public function index(Request $request): Response
    {
        return Inertia::render('Attempt/Mine/Index', ['quizzes' => $this->query->mine($request->user())]);
    }

    public function show(Request $request, int $id): Response
    {
        $quiz = Quiz::query()->findOrFail($id);
        Gate::authorize('take', $quiz);

        return Inertia::render('Attempt/Mine/Show', ['quiz' => $this->query->detailFor($quiz, $request->user())]);
    }

    public function start(Request $request, int $id): RedirectResponse
    {
        $quiz = Quiz::query()->findOrFail($id);
        Gate::authorize('take', $quiz);
        throw_if(app(SequentialAccess::class)->quizLocked($request->user(), $quiz), ValidationException::withMessages(['quiz' => 'Quiz terkunci: selesaikan semua materi Week ini (dan Week sebelumnya) dahulu.']));

        return to_route('attempt.take', $this->attempts->start($quiz, $request->user())->getKey());
    }
}
