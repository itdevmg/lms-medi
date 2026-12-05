<?php

declare(strict_types=1);

namespace App\Modules\Teaching;

use App\Core\Module\Module as BaseModule;

final class Module extends BaseModule
{
    public function key(): string
    {
        return 'teaching';
    }

    public function name(): string
    {
        return 'Kelas Saya';
    }

    public function description(): string
    {
        return 'Class yang ditugaskan kepada instructor yang sedang login.';
    }

    public function group(): string
    {
        return 'Learning';
    }

    public function order(): int
    {
        return 42;
    }

    public function navigation(): string
    {
        return '/teaching/classes';
    }

    public function abilities(): array
    {
        return ['view' => 'Lihat Class yang Diampu'];
    }
}
