<?php

declare(strict_types=1);

namespace App\Modules\Profile;

use App\Core\Module\Module as BaseModule;

final class Module extends BaseModule
{
    public function key(): string
    {
        return 'profile';
    }

    public function name(): string
    {
        return 'Profil';
    }

    public function description(): string
    {
        return 'Profil pengguna: melihat dan mengubah data diri sendiri.';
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
