<?php

declare(strict_types=1);

namespace App\Modules\Progress\Services;

use App\Models\User;
use App\Modules\ClassRoom\Models\ClassRoom;
use App\Modules\Learner\Services\CoursePlayerService;
use App\Modules\Progress\Events\CourseCompleted;
use App\Modules\Progress\Models\LearningHistory;

/**
 * Perintah progress: mencatat riwayat belajar (hanya ditambah) dan memicu CourseCompleted tepat sekali saat semua item
 * course selesai. Dipanggil oleh pendengar event modul lain (bukan panggilan langsung antar modul).
 */
final class ProgressService
{
    public function __construct(
        private readonly CoursePlayerService $player,
        private readonly ProgressCalculator $calculator,
    ) {}

    public function record(int $userId, int $classId, string $event, ?string $subjectType = null, ?int $subjectId = null): void
    {
        $class = ClassRoom::withoutGlobalScopes()->find($classId);
        if ($class === null) {
            return;
        }

        $this->write($userId, $class, $event, $subjectType, $subjectId);

        if (in_array($event, [LearningHistory::MATERIAL_COMPLETED, LearningHistory::QUIZ_SUBMITTED], true)) {
            $this->checkCompletion($userId, $class);
        }
    }

    /** Memeriksa ulang penyelesaian course tanpa menulis riwayat (mis. setelah attempt selesai dinilai). */
    public function recheck(int $userId, int $classId): void
    {
        $class = ClassRoom::withoutGlobalScopes()->find($classId);
        if ($class !== null) {
            $this->checkCompletion($userId, $class);
        }
    }

    private function checkCompletion(int $userId, ClassRoom $class): void
    {
        $user = User::query()->find($userId);
        if ($user === null || LearningHistory::withoutGlobalScopes()->where('user_id', $userId)->where('class_id', $class->getKey())->where('event', LearningHistory::COURSE_COMPLETED)->exists()) {
            return;
        }

        $progress = $this->player->build($class, $user)['progress'];
        if ($this->calculator->status($progress['done'], $progress['total']) === ProgressCalculator::COMPLETED) {
            $this->write($userId, $class, LearningHistory::COURSE_COMPLETED, null, null);
            event(new CourseCompleted($userId, $class->getKey()));
        }
    }

    private function write(int $userId, ClassRoom $class, string $event, ?string $subjectType, ?int $subjectId): void
    {
        (new LearningHistory)->forceFill([
            'user_id' => $userId, 'class_id' => $class->getKey(), 'organization_id' => $class->organization_id, 'branch_id' => $class->branch_id,
            'event' => $event, 'subject_type' => $subjectType, 'subject_id' => $subjectId,
        ])->save();
    }
}
