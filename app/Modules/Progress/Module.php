<?php

declare(strict_types=1);

namespace App\Modules\Progress;

use App\Core\Module\Module as BaseModule;
use App\Modules\Attempt\Events\AttemptGraded;
use App\Modules\Attempt\Events\AttemptSubmitted;
use App\Modules\Learner\Events\MaterialCompleted;
use App\Modules\Progress\Listeners\RecordLearningEvent;
use App\Modules\Submission\Events\AssignmentSubmitted;

final class Module extends BaseModule
{
    public function key(): string
    {
        return 'progress';
    }

    public function name(): string
    {
        return 'Progres';
    }

    public function description(): string
    {
        return 'Rekap progress belajar per class dan riwayat belajar (diperbarui lewat event, bukan panggilan langsung).';
    }

    public function group(): string
    {
        return 'Learning';
    }

    public function order(): int
    {
        return 49;
    }

    /** Dibuka dari ruang kerja class / beranda, bukan menu sendiri (menu diringkas). */
    public function navigation(): ?string
    {
        return null;
    }

    public function listeners(): array
    {
        return [
            MaterialCompleted::class => [[RecordLearningEvent::class, 'onMaterialCompleted']],
            AttemptSubmitted::class => [[RecordLearningEvent::class, 'onAttemptSubmitted']],
            AttemptGraded::class => [[RecordLearningEvent::class, 'onAttemptGraded']],
            AssignmentSubmitted::class => [[RecordLearningEvent::class, 'onAssignmentSubmitted']],
        ];
    }

    public function abilities(): array
    {
        return ['view' => 'Lihat Progress Peserta (class yang dikelola)'];
    }
}
