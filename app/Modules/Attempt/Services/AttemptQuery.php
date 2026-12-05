<?php

declare(strict_types=1);

namespace App\Modules\Attempt\Services;

use App\Models\User;
use App\Modules\Attempt\Enums\AttemptStatus;
use App\Modules\Attempt\Models\QuizAnswer;
use App\Modules\Attempt\Models\QuizAttempt;
use App\Modules\Enrollment\Services\EnrollmentAccess;
use App\Modules\Grading\Services\GradebookService;
use App\Modules\Question\Models\Question;
use App\Modules\Question\Models\QuestionOption;
use App\Modules\Quiz\Models\Quiz;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Query murni (CQS) quiz untuk peserta dan pengelola. Payload pengerjaan TIDAK PERNAH memuat kunci jawaban:
 * opsi dipilih tanpa kolom `is_correct`, dan soal isian/esai tidak membawa jawaban yang diterima.
 */
final class AttemptQuery
{
    public function __construct(
        private readonly QuizAttemptService $attempts,
        private readonly GradebookService $gradebook,
        private readonly EnrollmentAccess $access,
        private readonly QuizPassing $passing,
    ) {}

    /**
     * Quiz terbit pada class tempat peserta berstatus aktif, beserta pemakaian attempt.
     *
     * @return array<int, array<string, mixed>>
     */
    public function mine(User $user): array
    {
        $classIds = $this->access->workableClassIds($user);
        $quizzes = Quiz::query()->where('is_published', true)->whereIn('class_id', $classIds)
            ->with(['classRoom:id,name,course_id', 'classRoom.course:id,title'])->orderBy('available_until')->get();
        $attempts = QuizAttempt::query()->where('user_id', $user->getKey())->whereIn('quiz_id', $quizzes->pluck('id'))->get()->groupBy('quiz_id');

        return $quizzes->map(function (Quiz $q) use ($attempts): array {
            $mine = $attempts->get($q->id, collect());

            return [
                'id' => $q->id,
                'title' => $q->title,
                'course_title' => $q->classRoom->course->title,
                'class_name' => $q->classRoom->name,
                'state' => $this->state($q),
                'available_until' => $q->available_until?->toIso8601String(),
                'time_limit_min' => $q->time_limit_min,
                'attempts_used' => $mine->count(),
                'max_attempts' => $q->max_attempts,
                'in_progress' => $mine->contains(fn (QuizAttempt $a): bool => $a->isInProgress()),
            ];
        })->all();
    }

    /**
     * Rincian quiz untuk peserta: aturan, riwayat attempt sendiri, dan apakah boleh mulai.
     *
     * @return array<string, mixed>
     */
    public function detailFor(Quiz $quiz, User $user): array
    {
        $quiz->loadMissing(['classRoom:id,name,course_id', 'classRoom.course:id,title']);
        $mine = QuizAttempt::query()->where('quiz_id', $quiz->getKey())->where('user_id', $user->getKey())->orderByDesc('attempt_no')->get();
        $published = $this->gradebook->isPublished('quiz', $quiz->getKey());
        $open = $mine->first(fn (QuizAttempt $a): bool => $a->isInProgress());

        $blocked = match (true) {
            $open !== null => null,
            $this->state($quiz) === 'upcoming' => 'Quiz belum dibuka.',
            $this->state($quiz) === 'closed' => 'Quiz sudah ditutup.',
            $mine->count() >= $quiz->max_attempts => 'Batas attempt tercapai.',
            default => null,
        };

        return [
            'id' => $quiz->id,
            'title' => $quiz->title,
            'instructions' => $quiz->instructions ?? '',
            'course_title' => $quiz->classRoom->course->title,
            'class_name' => $quiz->classRoom->name,
            'time_limit_min' => $quiz->time_limit_min,
            'max_attempts' => $quiz->max_attempts,
            'passing_score' => $quiz->passing_score,
            'available_from' => $quiz->available_from?->toIso8601String(),
            'available_until' => $quiz->available_until?->toIso8601String(),
            'in_progress_attempt' => $open?->getKey(),
            'can_start' => $blocked === null,
            'blocked_reason' => $blocked,
            'attempts' => $mine->map(fn (QuizAttempt $a): array => [
                'id' => $a->id,
                'attempt_no' => $a->attempt_no,
                'status' => $a->status->value,
                'status_label' => $a->status->label(),
                'started_at' => $a->started_at->toIso8601String(),
                'submitted_at' => $a->submitted_at?->toIso8601String(),
                'timed_out' => $a->timed_out,
                // Skor baru terlihat setelah pengajar menerbitkan komponen nilai quiz ini.
                'score' => $published && $a->status === AttemptStatus::Graded ? ['points' => (float) $a->score, 'max' => (float) $a->max_score, 'passed' => $this->passing->isPassing((float) $a->score, (float) $a->max_score, $quiz->passing_score)] : null,
            ])->all(),
        ];
    }

    /**
     * Isi attempt yang sedang dikerjakan (soal menurut urutan attempt, jawaban tersimpan, sisa waktu server).
     *
     * @return array<string, mixed>
     */
    public function taking(QuizAttempt $attempt): array
    {
        $layout = $attempt->layout;
        $questions = Question::withoutGlobalScopes()->whereIn('id', $layout['questions'])->get(['id', 'type', 'body', 'points'])->keyBy('id');
        $options = QuestionOption::withoutGlobalScopes()->whereIn('question_id', $layout['questions'])->get(['id', 'question_id', 'body'])->keyBy('id');

        $items = [];
        foreach ($layout['questions'] as $id) {
            $question = $questions[$id];
            $items[] = [
                'id' => $id,
                'type' => $question->type->value,
                'body' => $question->body,
                'points' => $question->points,
                'options' => array_map(fn (int $optionId): array => ['id' => $optionId, 'body' => $options[$optionId]->body], $layout['options'][$id] ?? []),
            ];
        }

        $answers = [];
        $seq = 0;
        foreach (QuizAnswer::query()->where('attempt_id', $attempt->getKey())->get(['question_id', 'option_id', 'text', 'seq']) as $answer) {
            $answers[$answer->question_id] = ['option_id' => $answer->option_id, 'text' => $answer->text ?? ''];
            $seq = max($seq, $answer->seq);
        }

        return [
            'id' => $attempt->id,
            'quiz_id' => $attempt->quiz_id,
            'title' => $attempt->quiz->title,
            'attempt_no' => $attempt->attempt_no,
            'remaining_seconds' => $this->attempts->remainingSeconds($attempt),
            'last_seq' => $seq,
            'questions' => $items,
            'answers' => (object) $answers,
        ];
    }

    /**
     * Daftar attempt satu quiz untuk pengelola (terbaru dulu).
     *
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function forReview(Quiz $quiz, int $perPage = 20): LengthAwarePaginator
    {
        return QuizAttempt::query()->where('quiz_id', $quiz->getKey())->with('user:id,name,email')->withCount('answers')
            ->orderByDesc('started_at')->orderByDesc('id')->paginate(min(max($perPage, 5), 100))
            ->through(fn (QuizAttempt $a): array => $this->reviewRow($a));
    }

    /** @return array<string, mixed> */
    private function reviewRow(QuizAttempt $a): array
    {
        $row = [
            'id' => $a->id,
            'user_id' => $a->user_id,
            'user_name' => $a->user->name,
            'user_email' => $a->user->email,
            'attempt_no' => $a->attempt_no,
            'status' => $a->status->value,
            'status_label' => $a->status->label(),
            'started_at' => $a->started_at->toIso8601String(),
            'submitted_at' => $a->submitted_at?->toIso8601String(),
            'timed_out' => $a->timed_out,
            'answered' => $a->answers_count,
            'total' => count($a->layout['questions']),
        ];

        return $row;
    }

    private function state(Quiz $quiz): string
    {
        return match (true) {
            $quiz->available_from !== null && now()->lessThan($quiz->available_from) => 'upcoming',
            $quiz->available_until !== null && now()->greaterThan($quiz->available_until) => 'closed',
            default => 'open',
        };
    }
}
