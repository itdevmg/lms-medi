<?php

declare(strict_types=1);

namespace App\Modules\Quiz;

use App\Core\Module\Module as BaseModule;
use App\Modules\Quiz\Models\Quiz;
use App\Modules\Quiz\Policies\QuizPolicy;

final class Module extends BaseModule
{
    public function key(): string
    {
        return 'quiz';
    }

    public function name(): string
    {
        return 'Quiz';
    }

    public function description(): string
    {
        return 'Quiz/ujian per class: jadwal, batas waktu dan attempt, serta pemilihan soal dari bank soal.';
    }

    public function group(): string
    {
        return 'Learning';
    }

    public function order(): int
    {
        return 46;
    }

    /** Dibuka dari ruang kerja class / beranda, bukan menu sendiri (menu diringkas). */
    public function navigation(): ?string
    {
        return null;
    }

    public function policies(): array
    {
        return [Quiz::class => QuizPolicy::class];
    }

    public function abilities(): array
    {
        return [
            'view' => 'Lihat Quiz',
            'create' => 'Tambah Quiz',
            'update' => 'Ubah & Terbitkan Quiz',
            'delete' => 'Hapus Quiz',
        ];
    }
}
