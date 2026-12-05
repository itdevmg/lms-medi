<?php

declare(strict_types=1);

namespace App\Modules\Health\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Pemeriksaan kesehatan untuk pemantau uptime. Hasilnya hanya nama pemeriksaan dan lulus/gagal:
 * tanpa versi, path, atau pesan galat, karena endpoint-nya terbuka tanpa login.
 */
final class HealthCheckService
{
    /** Scheduler dianggap mati bila detak terakhirnya lebih tua dari ini (detak ditulis tiap menit). */
    public const SCHEDULER_STALE_SECONDS = 300;

    /** Antrean dianggap macet bila ada pekerjaan yang menunggu lebih lama dari ini. */
    public const QUEUE_STUCK_SECONDS = 900;

    /** Cadangan harian; toleransi 26 jam. */
    public const BACKUP_MAX_AGE_HOURS = 26;

    public const HEARTBEAT_KEY = 'scheduler:heartbeat';

    /** @return array<string, bool> nama pemeriksaan => lulus */
    public function run(): array
    {
        $checks = [
            'database' => $this->database(),
            'storage' => $this->storage(),
            'scheduler' => $this->scheduler(),
            'queue' => $this->queue(),
        ];

        // Cadangan hanya diwajibkan di produksi; di mesin pengembangan tidak ada jadwal yang berjalan.
        if (app()->isProduction()) {
            $checks['backup'] = $this->backup();
        }

        return $checks;
    }

    private function database(): bool
    {
        try {
            DB::select('select 1');

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    private function storage(): bool
    {
        try {
            $disk = Storage::disk('local');
            $disk->put('.health', (string) now()->timestamp);

            return $disk->exists('.health');
        } catch (Throwable) {
            return false;
        }
    }

    private function scheduler(): bool
    {
        try {
            $beat = Cache::get(self::HEARTBEAT_KEY);

            return is_int($beat) && now()->getTimestamp() - $beat <= self::SCHEDULER_STALE_SECONDS;
        } catch (Throwable) {
            return false;
        }
    }

    /** Hanya antrean database yang bisa diperiksa; driver lain (sync) dianggap lulus. */
    private function queue(): bool
    {
        if (config('queue.default') !== 'database') {
            return true;
        }

        try {
            $oldest = DB::table(config('queue.connections.database.table', 'jobs'))->min('available_at');

            return $oldest === null || now()->getTimestamp() - (int) $oldest <= self::QUEUE_STUCK_SECONDS;
        } catch (Throwable) {
            return false;
        }
    }

    private function backup(): bool
    {
        $disk = Storage::disk('local');
        $latest = collect($disk->files('backups'))->filter(fn (string $f): bool => str_starts_with(basename($f), 'lms-'))
            ->map(fn (string $f): int => $disk->lastModified($f))->max();

        return $latest !== null && now()->getTimestamp() - $latest <= self::BACKUP_MAX_AGE_HOURS * 3600;
    }
}
