<?php

declare(strict_types=1);

namespace App\Modules\Health;

use App\Core\Module\Module as BaseModule;

final class Module extends BaseModule
{
    public function key(): string
    {
        return 'health';
    }

    public function name(): string
    {
        return 'Kesehatan Sistem';
    }

    public function description(): string
    {
        return 'Pemeriksaan kesehatan untuk pemantau uptime: database, penyimpanan, scheduler, antrean, dan cadangan.';
    }

    public function group(): string
    {
        return 'System';
    }

    public function abilities(): array
    {
        return [];
    }
}
