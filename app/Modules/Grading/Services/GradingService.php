<?php

declare(strict_types=1);

namespace App\Modules\Grading\Services;

use App\Models\User;
use App\Modules\Attempt\Enums\AttemptStatus;
use App\Modules\Attempt\Events\AttemptGraded;
use App\Modules\Attempt\Models\QuizAnswer;
use App\Modules\Attempt\Models\QuizAttempt;
use App\Modules\Audit\Services\ActivityLogger;
use App\Modules\ClassRoom\Models\ClassRoom;
use App\Modules\Grading\Models\GradeItem;
use App\Modules\Question\Enums\QuestionType;
use App\Modules\Question\Models\Question;
use App\Modules\Submission\Enums\SubmissionStatus;
use App\Modules\Submission\Models\AssignmentSubmission;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Penilaian (doc/security/07): quiz objektif otomatis, esai manual, tugas manual (+ penalti keterlambatan).
 * Semua rumus di backend; setiap perubahan nilai lewat GradeRecorder (riwayat + audit). Hak menilai (pengelola class)
 * diperiksa Policy di controller; penilaian otomatis berjalan sebagai tindakan sistem (pelaku null).
 */
final class GradingService
{
    public function __construct(
        private readonly GradeRecorder $recorder,
        private readonly FinalScoreCalculator $calculator,
        private readonly ActivityLogger $audit,
    ) {}

    /** Menilai otomatis attempt yang baru dikumpulkan. Idempoten: hanya berlaku untuk status Submitted. */
    public function autoGradeAttempt(int $attemptId): void
    {
        $attempt = QuizAttempt::withoutGlobalScopes()->with('quiz')->find($attemptId);
        if ($attempt === null || $attempt->status !== AttemptStatus::Submitted) {
            return;
        }

        DB::transaction(function () use ($attempt): void {
            $questions = $this->questions($attempt);
            $answers = QuizAnswer::query()->where('attempt_id', $attempt->getKey())->get()->keyBy('question_id');

            foreach ($attempt->layout['questions'] as $id) {
                $answer = $answers->get($id);
                $question = $questions[$id];
                if ($answer === null || $question->type === QuestionType::Essay) {
                    continue; // tanpa jawaban = 0 poin; esai dinilai manual
                }

                $correct = $this->isCorrect($question, $answer);
                QuizAnswer::query()->where('attempt_id', $attempt->getKey())->where('question_id', $id)->update(['is_correct' => $correct, 'points' => $correct ? $question->points : 0]);
            }

            $this->finalize($attempt, null, announce: false); // QuizAttemptService mengumumkan AttemptGraded setelah semua pendengar Submitted selesai
        });
    }

    /**
     * Menilai jawaban esai secara manual (boleh dinilai ulang). `$grades`: question_id => [points, feedback].
     *
     * @param  array<int, array{points: float|int|string, feedback?: string|null}>  $grades
     */
    public function gradeEssays(QuizAttempt $attempt, array $grades, User $actor): void
    {
        throw_unless(in_array($attempt->status, [AttemptStatus::NeedsReview, AttemptStatus::Graded], true), ValidationException::withMessages(['attempt' => 'Attempt belum dapat dinilai.']));

        DB::transaction(function () use ($attempt, $grades, $actor): void {
            $questions = $this->questions($attempt);
            foreach ($grades as $questionId => $grade) {
                $question = $questions[$questionId] ?? null;
                throw_if($question === null || $question->type !== QuestionType::Essay, ValidationException::withMessages(['grades' => 'Hanya soal esai pada attempt ini yang dapat dinilai manual.']));
                throw_if((float) $grade['points'] < 0 || (float) $grade['points'] > $question->points, ValidationException::withMessages(["grades.{$questionId}.points" => "Poin harus 0–{$question->points}."]));

                QuizAnswer::query()->where('attempt_id', $attempt->getKey())->where('question_id', $questionId)
                    ->update(['points' => (float) $grade['points'], 'is_correct' => (float) $grade['points'] >= $question->points, 'feedback' => $grade['feedback'] ?? null, 'graded_by' => $actor->getKey()]);
            }

            $this->finalize($attempt, $actor, announce: true);
        });
    }

    /** Menilai pengumpulan tugas (versi terbaru saja). Nilai akhir memperhitungkan penalti keterlambatan. */
    public function gradeSubmission(AssignmentSubmission $submission, float $score, ?string $feedback, bool $returnForRevision, User $actor): void
    {
        $assignment = $submission->assignment;
        $latest = (int) AssignmentSubmission::query()->where('assignment_id', $assignment->getKey())->where('user_id', $submission->user_id)->max('version');
        throw_if($submission->version !== $latest, ValidationException::withMessages(['score' => 'Hanya versi pengumpulan terbaru yang dapat dinilai.']));
        throw_if($score < 0 || $score > $assignment->max_score, ValidationException::withMessages(['score' => "Nilai harus 0–{$assignment->max_score}."]));
        throw_if($returnForRevision && ! $assignment->allow_resubmit, ValidationException::withMessages(['return_for_revision' => 'Tugas ini tidak mengizinkan pengumpulan ulang.']));

        $penalty = $submission->is_late && $assignment->late_policy->value === 'penalty' ? $assignment->late_penalty_percent : null;
        $final = $this->calculator->withPenalty($score, (float) $assignment->max_score, $penalty);

        DB::transaction(function () use ($submission, $assignment, $score, $final, $feedback, $returnForRevision, $actor): void {
            $submission->forceFill([
                'status' => $returnForRevision ? SubmissionStatus::ReturnedForRevision : SubmissionStatus::Graded,
                'score' => $score, 'final_score' => $final, 'feedback' => $feedback, 'graded_by' => $actor->getKey(), 'graded_at' => now(),
            ])->save();

            if (! $returnForRevision) {
                $class = ClassRoom::withoutGlobalScopes()->findOrFail($assignment->class_id);
                $student = User::query()->findOrFail($submission->user_id);
                $this->recorder->record($class, GradeItem::SOURCE_ASSIGNMENT, $assignment->getKey(), $assignment->title, (float) $assignment->max_score, $student, $final, $feedback, $actor, "Penilaian tugas versi {$submission->version}");
            }

            $this->audit->log('grade', $returnForRevision ? 'submission.returned' : 'submission.graded', $submission, ['assignment_id' => $assignment->getKey(), 'score' => $score, 'final_score' => $final], $actor);
        });
    }

    /** Menutup penilaian attempt: hitung skor; bila tak ada esai tersisa → Graded dan catat nilai komponen. */
    private function finalize(QuizAttempt $attempt, ?User $actor, bool $announce): void
    {
        $questions = $this->questions($attempt);
        $answers = QuizAnswer::query()->where('attempt_id', $attempt->getKey())->get()->keyBy('question_id');

        $max = 0.0;
        $score = 0.0;
        $pendingEssay = false;
        foreach ($attempt->layout['questions'] as $id) {
            $max += $questions[$id]->points;
            $answer = $answers->get($id);
            $score += (float) ($answer->points ?? 0);
            $pendingEssay = $pendingEssay || ($questions[$id]->type === QuestionType::Essay && $answer !== null && filled($answer->text) && $answer->points === null);
        }

        $attempt->forceFill([
            'score' => $score, 'max_score' => $max,
            'status' => $pendingEssay ? AttemptStatus::NeedsReview : AttemptStatus::Graded,
            'graded_at' => $pendingEssay ? null : now(),
        ])->save();

        if (! $pendingEssay) {
            $this->recordQuizGrade($attempt, $actor);
            if ($announce) {
                event(new AttemptGraded($attempt->getKey()));
            }
        }
    }

    /** Nilai komponen quiz = persentase attempt TERBAIK yang sudah dinilai. */
    private function recordQuizGrade(QuizAttempt $attempt, ?User $actor): void
    {
        $quiz = $attempt->quiz;
        $best = QuizAttempt::withoutGlobalScopes()->where('quiz_id', $quiz->getKey())->where('user_id', $attempt->user_id)->where('status', AttemptStatus::Graded->value)->get()
            ->map(fn (QuizAttempt $a): float => $this->calculator->percent((float) $a->score, (float) $a->max_score))->max() ?? 0.0;

        $class = ClassRoom::withoutGlobalScopes()->findOrFail($quiz->class_id);
        $student = User::query()->findOrFail($attempt->user_id);
        $this->recorder->record($class, GradeItem::SOURCE_QUIZ, $quiz->getKey(), $quiz->title, 100, $student, $best, null, $actor, "Quiz attempt #{$attempt->attempt_no}");
    }

    /** @return Collection<int, Question> */
    private function questions(QuizAttempt $attempt)
    {
        return Question::withoutGlobalScopes()->with(['options' => fn ($q) => $q->withTrashed()])->whereIn('id', $attempt->layout['questions'])->get()->keyBy('id');
    }

    private function isCorrect(Question $question, QuizAnswer $answer): bool
    {
        if ($question->type->picksOption()) {
            return $answer->option_id !== null && $question->options->firstWhere('id', $answer->option_id)?->is_correct === true;
        }

        $given = $this->normalize((string) $answer->text);

        return $given !== '' && $question->options->contains(fn ($o): bool => $o->is_correct && $this->normalize($o->body) === $given);
    }

    /** Pencocokan terkontrol isian singkat: abaikan huruf besar/kecil dan spasi berlebih. */
    private function normalize(string $text): string
    {
        return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $text)));
    }
}
