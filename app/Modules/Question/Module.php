<?php

declare(strict_types=1);

namespace App\Modules\Question;

use App\Core\Module\Module as BaseModule;
use App\Modules\Question\Models\Question;
use App\Modules\Question\Policies\QuestionPolicy;

final class Module extends BaseModule
{
    public function key(): string
    {
        return 'question';
    }

    public function name(): string
    {
        return 'Bank Soal';
    }

    public function description(): string
    {
        return 'Bank soal per course (pilihan ganda, benar/salah, isian singkat, esai) yang dipakai ulang antar quiz.';
    }

    public function group(): string
    {
        return 'Learning';
    }

    public function order(): int
    {
        return 47;
    }

    public function navigation(): string
    {
        return '/admin/questions';
    }

    public function policies(): array
    {
        return [Question::class => QuestionPolicy::class];
    }

    public function abilities(): array
    {
        return [
            'view' => 'Lihat Bank Soal',
            'create' => 'Tambah Soal',
            'update' => 'Ubah Soal',
            'delete' => 'Hapus Soal',
        ];
    }
}
