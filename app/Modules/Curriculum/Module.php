<?php

declare(strict_types=1);

namespace App\Modules\Curriculum;

use App\Core\Module\Module as BaseModule;

final class Module extends BaseModule
{
    public function key(): string
    {
        return 'curriculum';
    }

    public function name(): string
    {
        return 'Paket Matkul';
    }

    public function description(): string
    {
        return 'Matkul yang diikuti tiap program studi per semester; ditetapkan admin pusat.';
    }

    public function group(): string
    {
        return 'Academic';
    }

    public function order(): int
    {
        return 21;
    }

    public function navigation(): string
    {
        return '/admin/curriculum';
    }

    public function abilities(): array
    {
        return [
            'view' => 'Lihat Paket Matkul',
            'create' => 'Tambah Matkul ke Paket',
            'delete' => 'Keluarkan Matkul dari Paket',
        ];
    }
}
