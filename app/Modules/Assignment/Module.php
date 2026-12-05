<?php

declare(strict_types=1);

namespace App\Modules\Assignment;

use App\Core\Module\Module as BaseModule;
use App\Modules\Assignment\Models\Assignment;
use App\Modules\Assignment\Policies\AssignmentPolicy;

final class Module extends BaseModule
{
    public function key(): string
    {
        return 'assignment';
    }

    public function name(): string
    {
        return 'Tugas';
    }

    public function description(): string
    {
        return 'Tugas per class: tenggat, kebijakan keterlambatan, dan penerbitan.';
    }

    public function group(): string
    {
        return 'Learning';
    }

    public function order(): int
    {
        return 45;
    }

    /** Dibuka dari ruang kerja class / beranda, bukan menu sendiri (menu diringkas). */
    public function navigation(): ?string
    {
        return null;
    }

    public function policies(): array
    {
        return [Assignment::class => AssignmentPolicy::class];
    }

    public function abilities(): array
    {
        return [
            'view' => 'Lihat Assignment',
            'create' => 'Tambah Assignment',
            'update' => 'Ubah & Terbitkan Assignment',
            'delete' => 'Hapus Assignment',
        ];
    }
}
