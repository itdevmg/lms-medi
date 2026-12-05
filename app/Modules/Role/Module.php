<?php

declare(strict_types=1);

namespace App\Modules\Role;

use App\Core\Module\Module as BaseModule;

final class Module extends BaseModule
{
    public function key(): string
    {
        return 'role';
    }

    public function name(): string
    {
        return 'Role & Permission';
    }

    public function description(): string
    {
        return 'Manajemen role dan hak akses (permission) pengguna.';
    }

    public function group(): string
    {
        return 'System';
    }

    public function order(): int
    {
        return 90;
    }

    public function navigation(): string
    {
        return '/admin/roles';
    }

    public function abilities(): array
    {
        return [
            'view' => 'Lihat Role',
            'create' => 'Tambah Role',
            'update' => 'Ubah Role & Permission',
            'delete' => 'Hapus Role',
        ];
    }
}
