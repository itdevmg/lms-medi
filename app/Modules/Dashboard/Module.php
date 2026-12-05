<?php

declare(strict_types=1);

namespace App\Modules\Dashboard;

use App\Core\Module\Module as BaseModule;

final class Module extends BaseModule
{
    public function key(): string
    {
        return 'dashboard';
    }

    public function name(): string
    {
        return 'Beranda';
    }

    public function description(): string
    {
        return 'LMS dashboard with learning activity and progress summary.';
    }

    public function group(): string
    {
        return 'General';
    }

    public function order(): int
    {
        return 1;
    }

    public function navigation(): string
    {
        return '/dashboard';
    }

    public function abilities(): array
    {
        return [
            'view' => 'View Dashboard',
        ];
    }
}
