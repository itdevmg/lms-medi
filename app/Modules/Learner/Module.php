<?php

declare(strict_types=1);

namespace App\Modules\Learner;

use App\Core\Module\Module as BaseModule;

final class Module extends BaseModule
{
    public function key(): string
    {
        return 'learner';
    }

    public function name(): string
    {
        return 'Course Saya';
    }

    public function description(): string
    {
        return 'Course mahasiswa yang sedang login: sudah disediakan sesuai rombongan/program studi sejak login (tanpa kode).';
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
        return '/my/courses';
    }

    public function abilities(): array
    {
        return [
            'view' => 'Lihat Course yang Diikuti',
        ];
    }
}
