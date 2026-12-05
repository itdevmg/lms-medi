<?php

declare(strict_types=1);

namespace App\Modules\Academic;

use App\Core\Module\Module as BaseModule;

final class Module extends BaseModule
{
    public function key(): string
    {
        return 'academic';
    }

    public function name(): string
    {
        return 'Academic Period';
    }

    public function description(): string
    {
        return 'Tahun akademik, semester, dan penentuan periode akademik aktif.';
    }

    public function group(): string
    {
        return 'Academic';
    }

    public function order(): int
    {
        return 30;
    }

    public function navigation(): string
    {
        return '/admin/academic/years';
    }

    public function abilities(): array
    {
        return [
            'view' => 'Lihat Periode Akademik',
            'create' => 'Tambah Periode Akademik',
            'update' => 'Ubah & Aktifkan Periode Akademik',
            'delete' => 'Hapus Periode Akademik',
        ];
    }
}
