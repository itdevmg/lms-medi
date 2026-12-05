<?php

declare(strict_types=1);

namespace App\Modules\Progress\Listeners;

use App\Modules\Attempt\Events\AttemptGraded;
use App\Modules\Attempt\Events\AttemptSubmitted;
use App\Modules\Attempt\Models\QuizAttempt;
use App\Modules\Learner\Events\MaterialCompleted;
use App\Modules\Progress\Models\LearningHistory;
use App\Modules\Progress\Services\ProgressService;
use App\Modules\Submission\Events\AssignmentSubmitted;

/** Menerjemahkan event modul lain menjadi riwayat belajar + pemeriksaan penyelesaian course. */
final class RecordLearningEvent
{
    public function __construct(
        private readonly ProgressService $progress,
    ) {}

    public function onMaterialCompleted(MaterialCompleted $e): void
    {
        $this->progress->record($e->userId, $e->classId, LearningHistory::MATERIAL_COMPLETED, 'material', $e->materialId);
    }

    public function onAttemptSubmitted(AttemptSubmitted $e): void
    {
        $attempt = QuizAttempt::withoutGlobalScopes()->with('quiz')->find($e->attemptId);
        if ($attempt !== null) {
            $this->progress->record($attempt->user_id, $attempt->quiz->class_id, LearningHistory::QUIZ_SUBMITTED, 'quiz', $attempt->quiz_id);
        }
    }

    public function onAttemptGraded(AttemptGraded $e): void
    {
        $attempt = QuizAttempt::withoutGlobalScopes()->with('quiz')->find($e->attemptId);
        if ($attempt !== null) {
            $this->progress->recheck($attempt->user_id, $attempt->quiz->class_id);
        }
    }

    public function onAssignmentSubmitted(AssignmentSubmitted $e): void
    {
        $this->progress->record($e->userId, $e->classId, LearningHistory::ASSIGNMENT_SUBMITTED, 'assignment', $e->assignmentId);
    }
}
