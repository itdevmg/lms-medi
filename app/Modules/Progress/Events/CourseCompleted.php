<?php

declare(strict_types=1);

namespace App\Modules\Progress\Events;

/** Seluruh item course sudah selesai bagi peserta (dipicu sekali). Titik sambung pasca-MVP; belum ada pendengar (tanpa sertifikat). */
final class CourseCompleted
{
    public function __construct(
        public readonly int $userId,
        public readonly int $classId,
    ) {}
}
