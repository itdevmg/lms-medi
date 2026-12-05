<?php

declare(strict_types=1);

namespace App\Modules\Attempt\Events;

/** Attempt selesai dinilai (otomatis atau setelah esai dinilai). Pendengar: pemeriksaan penyelesaian course (modul Progress). */
final class AttemptGraded
{
    public function __construct(
        public readonly int $attemptId,
    ) {}
}
