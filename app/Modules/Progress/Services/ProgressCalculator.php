<?php

declare(strict_types=1);

namespace App\Modules\Progress\Services;

/** Rumus progress course (murni, diuji unit): selesai ÷ total item terlihat, dibulatkan ke persen bulat. Satu tempat untuk semua halaman. */
final class ProgressCalculator
{
    public const IN_PROGRESS = 'in_progress';

    public const COMPLETED = 'completed';

    public const NOT_STARTED = 'not_started';

    public function percent(int $done, int $total): int
    {
        if ($total <= 0) {
            return 0;
        }

        return (int) round(min($done, $total) * 100 / $total);
    }

    /** not_started, in_progress, atau completed (semua item selesai, atau pernah selesai: status selesai bersifat tetap walau ada item baru). */
    public function status(int $done, int $total, bool $alreadyCompleted = false): string
    {
        return match (true) {
            $alreadyCompleted, $total > 0 && $done >= $total => self::COMPLETED,
            $done > 0 => self::IN_PROGRESS,
            default => self::NOT_STARTED,
        };
    }

    public function label(string $status): string
    {
        return match ($status) {
            self::COMPLETED => 'Selesai',
            self::IN_PROGRESS => 'Sedang belajar',
            default => 'Belum mulai',
        };
    }
}
