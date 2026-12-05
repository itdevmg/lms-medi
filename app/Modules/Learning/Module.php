<?php

declare(strict_types=1);

namespace App\Modules\Learning;

use App\Core\Module\Module as BaseModule;
use App\Modules\Course\Models\Course;
use App\Modules\Learning\Policies\CourseContentPolicy;

final class Module extends BaseModule
{
    public function key(): string
    {
        return 'learning';
    }

    public function name(): string
    {
        return 'Learning Content';
    }

    public function description(): string
    {
        return 'Kerangka konten course: modul, lesson, dan materi (teks, PDF, video, dokumen, tautan, lampiran).';
    }

    public function group(): string
    {
        return 'Learning';
    }

    public function order(): int
    {
        return 43;
    }

    public function policies(): array
    {
        return [Course::class => CourseContentPolicy::class];
    }

    public function abilities(): array
    {
        return [
            'view' => 'Lihat Konten Pembelajaran',
            'manage' => 'Kelola Konten (modul, lesson, materi)',
            'manage_all' => 'Kelola Konten semua Course (tanpa batas penugasan)',
        ];
    }
}
