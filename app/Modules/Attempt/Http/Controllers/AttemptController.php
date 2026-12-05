<?php

declare(strict_types=1);

namespace App\Modules\Attempt\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Attempt\Http\Requests\SaveAnswerRequest;
use App\Modules\Attempt\Models\QuizAttempt;
use App\Modules\Attempt\Services\AttemptQuery;
use App\Modules\Attempt\Services\QuizAttemptService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Pengerjaan quiz: muat soal sekali, autosave jawaban (JSON ringan), dan kumpulkan. Semua dibatasi ke attempt milik sendiri. */
final class AttemptController extends Controller
{
    public function __construct(
        private readonly QuizAttemptService $attempts,
        private readonly AttemptQuery $query,
    ) {}

    public function take(Request $request, int $id): Response|RedirectResponse
    {
        $attempt = $this->attempts->findMine($id, $request->user());
        $this->attempts->closeIfExpired($attempt);

        if (! $attempt->isInProgress()) {
            return $this->backToQuiz($attempt)->with('info', 'Attempt ini sudah dikumpulkan.');
        }

        return Inertia::render('Attempt/Take', ['attempt' => $this->query->taking($attempt)]);
    }

    public function answer(SaveAnswerRequest $request, int $id): JsonResponse
    {
        $attempt = $this->attempts->findMine($id, $request->user());
        $data = $request->validated();

        $this->attempts->saveAnswer($attempt, (int) $data['question_id'], isset($data['option_id']) ? (int) $data['option_id'] : null, $data['text'] ?? null, (int) $data['seq']);

        return response()->json(['ok' => true, 'remaining_seconds' => $this->attempts->remainingSeconds($attempt)]);
    }

    public function submit(Request $request, int $id): RedirectResponse
    {
        $attempt = $this->attempts->submit($this->attempts->findMine($id, $request->user()));

        return $this->backToQuiz($attempt)->with('success', 'Jawaban Anda sudah dikumpulkan.');
    }

    /** Setelah ujian, peserta kembali ke quiz di dalam pemutar course class-nya (bukan halaman quiz terpisah). */
    private function backToQuiz(QuizAttempt $attempt): RedirectResponse
    {
        $classId = $attempt->quiz->class_id;

        return to_route('learner.player', ['class' => $classId, 'item' => "quiz:{$attempt->quiz_id}"]);
    }
}
