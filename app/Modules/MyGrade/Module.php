<?php

declare(strict_types=1);

namespace App\Modules\MyGrade;

use App\Core\Module\Module as BaseModule;

final class Module extends BaseModule
{
    public function key(): string
    {
        return 'mygrade';
    }

    public function name(): string
    {
        return 'Nilai Saya';
    }

    public function description(): string
    {
        return 'Nilai peserta sendiri (komponen yang sudah diterbitkan) dan nilai akhir sementara.';
    }

    public function group(): string
    {
        return 'Learning';
    }

    public function order(): int
    {
        return 43;
    }

    public function navigation(): string
    {
        return '/my/grades';
    }

    public function abilities(): array
    {
        return ['view' => 'Lihat Nilai Saya'];
    }
}
