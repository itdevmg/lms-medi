<?php

declare(strict_types=1);

namespace App\Modules\Grading;

use App\Core\Module\Module as BaseModule;
use App\Modules\Attempt\Events\AttemptSubmitted;
use App\Modules\Grading\Listeners\GradeSubmittedAttempt;

final class Module extends BaseModule
{
    public function key(): string
    {
        return 'grading';
    }

    public function name(): string
    {
        return 'Buku Nilai';
    }

    public function description(): string
    {
        return 'Penilaian tugas dan quiz (otomatis + manual), bobot komponen, penerbitan nilai, dan nilai akhir.';
    }

    public function group(): string
    {
        return 'Learning';
    }

    public function order(): int
    {
        return 48;
    }

    /** Dibuka dari ruang kerja class / beranda, bukan menu sendiri (menu diringkas). */
    public function navigation(): ?string
    {
        return null;
    }

    public function listeners(): array
    {
        return [AttemptSubmitted::class => [GradeSubmittedAttempt::class]];
    }

    public function abilities(): array
    {
        return [
            'view' => 'Lihat Gradebook & Pengumpulan/Attempt',
            'manage' => 'Menilai, Atur Bobot, dan Terbitkan Nilai',
        ];
    }
}
