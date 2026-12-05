<?php

declare(strict_types=1);

namespace App\Modules\Enrollment;

use App\Core\Module\Module as BaseModule;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Enrollment\Policies\EnrollmentPolicy;

final class Module extends BaseModule
{
    public function key(): string
    {
        return 'enrollment';
    }

    public function name(): string
    {
        return 'Peserta';
    }

    public function description(): string
    {
        return 'Peserta class: pendaftaran, persetujuan join, dan status keikutsertaan.';
    }

    public function group(): string
    {
        return 'Learning';
    }

    public function order(): int
    {
        return 44;
    }

    /** Dibuka dari ruang kerja class / beranda, bukan menu sendiri (menu diringkas). */
    public function navigation(): ?string
    {
        return null;
    }

    public function policies(): array
    {
        return [Enrollment::class => EnrollmentPolicy::class];
    }

    public function abilities(): array
    {
        return [
            'view' => 'Lihat Peserta Class',
            'create' => 'Daftarkan Peserta & Kelola Kode Join',
            'update' => 'Ubah Status Peserta (setujui, tangguhkan, keluarkan, selesai)',
        ];
    }
}
