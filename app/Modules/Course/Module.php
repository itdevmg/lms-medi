<?php

declare(strict_types=1);

namespace App\Modules\Course;

use App\Core\Module\Module as BaseModule;

final class Module extends BaseModule
{
    public function key(): string
    {
        return 'course';
    }

    public function name(): string
    {
        return 'Courses';
    }

    public function description(): string
    {
        return 'Course (unit pembelajaran utama), kategori, dan status publikasinya.';
    }

    public function group(): string
    {
        return 'Learning';
    }

    public function order(): int
    {
        return 40;
    }

    public function navigation(): string
    {
        return '/admin/courses';
    }

    public function abilities(): array
    {
        return [
            'view' => 'Lihat Course',
            'create' => 'Tambah Course',
            'update' => 'Ubah Course',
            'delete' => 'Hapus Course',
            'publish' => 'Publikasi / Arsipkan Course',
            'template' => 'Kelola Template Course Pusat (tandai template; ubah materi inti template)',
        ];
    }
}
