<?php

declare(strict_types=1);

namespace App\Modules\Submission\Events;

/** Peserta mengumpulkan tugas (setiap versi). Pendengar: riwayat belajar (modul Progress). */
final class AssignmentSubmitted
{
    public function __construct(
        public readonly int $userId,
        public readonly int $classId,
        public readonly int $assignmentId,
    ) {}
}
