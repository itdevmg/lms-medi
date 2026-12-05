<?php

declare(strict_types=1);

namespace App\Modules\Attempt\Console;

use App\Modules\Attempt\Services\QuizAttemptService;
use Illuminate\Console\Command;

/**
 * Menutup attempt quiz yang melewati batas waktu padahal pesertanya tidak kembali (peramban ditutup, baterai habis).
 * Tanpa ini attempt tertinggal `in_progress` selamanya: tidak dinilai dan tidak masuk progress. Dijadwalkan tiap menit.
 */
final class CloseExpiredAttemptsCommand extends Command
{
    protected $signature = 'attempts:close-expired';

    protected $description = 'Tutup (kumpulkan paksa) attempt quiz yang melewati batas waktu, lalu picu penilaian otomatis';

    public function handle(QuizAttemptService $attempts): int
    {
        $closed = $attempts->closeAllExpired();
        $this->info("{$closed} attempt ditutup.");

        return self::SUCCESS;
    }
}
