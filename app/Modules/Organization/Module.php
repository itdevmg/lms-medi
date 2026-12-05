<?php

declare(strict_types=1);

namespace App\Modules\Organization;

use App\Core\Module\Module as BaseModule;

final class Module extends BaseModule
{
    public function key(): string
    {
        return 'organization';
    }

    public function name(): string
    {
        return 'Organization';
    }

    public function description(): string
    {
        return 'Struktur organisasi: organisasi, cabang, program studi, serta profil mahasiswa dan dosen.';
    }

    public function group(): string
    {
        return 'Academic';
    }

    public function order(): int
    {
        return 20;
    }

    public function navigation(): string
    {
        return '/admin/organization/organizations';
    }

    public function abilities(): array
    {
        return [
            'view' => 'Lihat Organisasi',
            'create' => 'Tambah Data Organisasi',
            'update' => 'Ubah Data Organisasi',
            'delete' => 'Hapus Data Organisasi',
            'scope' => 'Kelola Cakupan Data Pengguna',
            'cross_branch' => 'Akses Lintas Organisasi/Cabang (peran pusat; tercatat di audit)',
        ];
    }
}
