<?php

declare(strict_types=1);

namespace App\Modules\Grading\Listeners;

use App\Modules\Attempt\Events\AttemptSubmitted;
use App\Modules\Grading\Services\GradingService;

/** Penilaian otomatis begitu attempt dikumpulkan (ringan: O(jumlah soal); dapat dibungkus job antrean pada M14 bila uji beban perlu). */
final class GradeSubmittedAttempt
{
    public function __construct(
        private readonly GradingService $grading,
    ) {}

    public function handle(AttemptSubmitted $event): void
    {
        $this->grading->autoGradeAttempt($event->attemptId);
    }
}
