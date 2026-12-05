<?php

declare(strict_types=1);

namespace App\Modules\Cohort;

use App\Core\Module\Module as BaseModule;

final class Module extends BaseModule
{
    public function key(): string
    {
        return 'cohort';
    }

    public function name(): string
    {
        return 'Rombongan';
    }

    public function description(): string
    {
        return 'Rombongan mahasiswa (program studi + angkatan + cabang) dan daftar ulang otomatis ke seluruh matkul paketnya.';
    }

    public function group(): string
    {
        return 'Academic';
    }

    public function order(): int
    {
        return 22;
    }

    public function navigation(): string
    {
        return '/admin/cohorts';
    }

    public function abilities(): array
    {
        return [
            'view' => 'Lihat Rombongan',
            'create' => 'Tambah Rombongan',
            'update' => 'Ubah Rombongan',
            'delete' => 'Hapus Rombongan',
            'provision' => 'Daftar Ulang (siapkan class & daftarkan rombongan)',
        ];
    }
}
