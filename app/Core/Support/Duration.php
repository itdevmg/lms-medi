<?php

declare(strict_types=1);

namespace App\Core\Support;

/** Lama waktu dalam menit sebagai teks Indonesia, untuk pesan dan ringkasan lintas modul. Murni, tanpa UI. */
final class Duration
{
    /** 332 -> "5 jam 32 menit"; kurang dari satu jam -> "45 menit"; tepat jam -> "2 jam". */
    public static function text(int $minutes): string
    {
        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        return match (true) {
            $hours === 0 => "{$rest} menit",
            $rest === 0 => "{$hours} jam",
            default => "{$hours} jam {$rest} menit",
        };
    }
}
