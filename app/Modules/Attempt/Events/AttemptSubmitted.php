<?php

declare(strict_types=1);

namespace App\Modules\Attempt\Events;

/** Attempt baru saja dikumpulkan (sekali per attempt). Pendengar: penilaian otomatis (modul Grading). */
final class AttemptSubmitted
{
    public function __construct(
        public readonly int $attemptId,
    ) {}
}
