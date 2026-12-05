<?php

declare(strict_types=1);

namespace App\Modules\Learner\Events;

/** Peserta menyelesaikan sebuah materi (sekali per materi). Pendengar: riwayat & progress (modul Progress). */
final class MaterialCompleted
{
    public function __construct(
        public readonly int $userId,
        public readonly int $classId,
        public readonly int $materialId,
    ) {}
}
