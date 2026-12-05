<?php

declare(strict_types=1);

namespace App\Modules\Attempt;

use App\Core\Module\Module as BaseModule;

final class Module extends BaseModule
{
    public function key(): string
    {
        return 'attempt';
    }

    public function name(): string
    {
        return 'Quiz Saya';
    }

    public function description(): string
    {
        return 'Quiz peserta: memulai attempt, mengerjakan dengan autosave dan timer server, dan mengumpulkan.';
    }

    public function group(): string
    {
        return 'Learning';
    }

    public function order(): int
    {
        return 42;
    }

    /** Dibuka dari ruang kerja class / beranda, bukan menu sendiri (menu diringkas). */
    public function navigation(): ?string
    {
        return null;
    }

    public function abilities(): array
    {
        return [
            'view' => 'Lihat Quiz Saya',
            'take' => 'Mengerjakan Quiz',
            'review' => 'Lihat Attempt Peserta (class yang dikelola)',
        ];
    }
}
