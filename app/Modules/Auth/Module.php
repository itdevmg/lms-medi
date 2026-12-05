<?php

declare(strict_types=1);

namespace App\Modules\Auth;

use App\Core\Module\Module as BaseModule;

final class Module extends BaseModule
{
    public function key(): string
    {
        return 'auth';
    }

    public function name(): string
    {
        return 'Authentication';
    }

    public function description(): string
    {
        return 'Account authentication (login and logout).';
    }

    public function group(): string
    {
        return 'System';
    }

    public function navigation(): ?string
    {
        return null;
    }

    public function abilities(): array
    {
        return [];
    }
}
