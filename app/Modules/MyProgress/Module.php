<?php

declare(strict_types=1);

namespace App\Modules\MyProgress;

use App\Core\Module\Module as BaseModule;

final class Module extends BaseModule
{
    public function key(): string
    {
        return 'myprogress';
    }

    public function name(): string
    {
        return 'Progres Saya';
    }

    public function description(): string
    {
        return 'Progress belajar peserta sendiri per course dan riwayat aktivitas terbaru.';
    }

    public function group(): string
    {
        return 'Learning';
    }

    public function order(): int
    {
        return 44;
    }

    /** Dibuka dari ruang kerja class / beranda, bukan menu sendiri (menu diringkas). */
    public function navigation(): ?string
    {
        return null;
    }

    public function abilities(): array
    {
        return ['view' => 'Lihat Progress Saya'];
    }
}
