<?php

declare(strict_types=1);

namespace App\Modules\Submission\Enums;

/**
 * Status pengumpulan tugas. M6 menetapkan Submitted/Late; status penilaian (graded, returned_for_revision)
 * ditambahkan pada M7. `not_submitted` bukan baris data: hanya keadaan tanpa pengumpulan.
 */
enum SubmissionStatus: string
{
    case Submitted = 'submitted';
    case Late = 'late';
    case Graded = 'graded';
    case ReturnedForRevision = 'returned_for_revision';

    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Terkumpul',
            self::Late => 'Terlambat',
            self::Graded => 'Dinilai',
            self::ReturnedForRevision => 'Dikembalikan untuk revisi',
        };
    }
}
