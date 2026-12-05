<?php

declare(strict_types=1);

namespace App\Modules\Submission;

use App\Core\Module\Module as BaseModule;
use App\Modules\Submission\Models\AssignmentSubmission;
use App\Modules\Submission\Policies\SubmissionPolicy;

final class Module extends BaseModule
{
    public function key(): string
    {
        return 'submission';
    }

    public function name(): string
    {
        return 'Tugas Saya';
    }

    public function description(): string
    {
        return 'Tugas peserta: mengumpulkan jawaban (teks, tautan, berkas) dan melihat riwayat versi sendiri.';
    }

    public function group(): string
    {
        return 'Learning';
    }

    public function order(): int
    {
        return 41;
    }

    /** Dibuka dari ruang kerja class / beranda, bukan menu sendiri (menu diringkas). */
    public function navigation(): ?string
    {
        return null;
    }

    public function policies(): array
    {
        return [AssignmentSubmission::class => SubmissionPolicy::class];
    }

    public function abilities(): array
    {
        return [
            'view' => 'Lihat Tugas Saya',
            'create' => 'Kumpulkan Tugas',
            'review' => 'Lihat Pengumpulan Peserta (class yang dikelola)',
        ];
    }
}
