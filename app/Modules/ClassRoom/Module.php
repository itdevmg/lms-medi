<?php

declare(strict_types=1);

namespace App\Modules\ClassRoom;

use App\Core\Module\Module as BaseModule;
use App\Modules\ClassRoom\Models\ClassRoom;
use App\Modules\ClassRoom\Policies\ClassRoomPolicy;

final class Module extends BaseModule
{
    public function key(): string
    {
        return 'class';
    }

    public function name(): string
    {
        return 'Kelas';
    }

    public function description(): string
    {
        return 'Class (kelompok peserta pada course): periode, kapasitas, dan penugasan instructor.';
    }

    public function group(): string
    {
        return 'Learning';
    }

    public function order(): int
    {
        return 41;
    }

    public function navigation(): string
    {
        return '/admin/classes';
    }

    public function policies(): array
    {
        return [ClassRoom::class => ClassRoomPolicy::class];
    }

    public function abilities(): array
    {
        return [
            'view' => 'Lihat Class',
            'create' => 'Tambah Class',
            'update' => 'Ubah Class & Instructor',
            'delete' => 'Hapus Class',
            'manage_all' => 'Akses ke semua Class (tanpa batas penugasan)',
        ];
    }
}
