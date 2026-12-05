<?php

declare(strict_types=1);

namespace App\Modules\Attempt\Enums;

/** Status attempt: InProgress → Submitted → (NeedsReview →) Graded. Penilaian oleh modul Grading (M7). */
enum AttemptStatus: string
{
    case InProgress = 'in_progress';
    case Submitted = 'submitted';
    case NeedsReview = 'needs_review';
    case Graded = 'graded';

    public function label(): string
    {
        return match ($this) {
            self::InProgress => 'Sedang dikerjakan',
            self::Submitted => 'Dikumpulkan',
            self::NeedsReview => 'Menunggu penilaian esai',
            self::Graded => 'Dinilai',
        };
    }
}
