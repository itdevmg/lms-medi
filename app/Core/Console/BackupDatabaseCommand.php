<?php

declare(strict_types=1);

namespace App\Core\Console;

use Illuminate\Console\Command;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

/**
 * Cadangan database terjadwal ke disk privat (storage/app/private/backups), bukan ke folder publik.
 * MySQL memakai mysqldump (path bisa diatur lewat DB_DUMP_BINARY) yang dialirkan ke berkas gzip; sqlite menyalin berkasnya.
 * Setiap cadangan diperiksa (tidak terpotong / bukan berkas rusak) sebelum dianggap berhasil, lalu disalin ke
 * disk luar server bila BACKUP_OFFSITE_DISK diatur. Perintah ini TIDAK menghapus cadangan lama: cadangan
 * lebih tua dari --report-after hari hanya dilaporkan, penghapusannya menunggu izin tertulis pemilik sistem.
 * Satu-satunya berkas yang dibuang adalah berkas cadangan yang baru dibuat dan gagal diperiksa.
 */
final class BackupDatabaseCommand extends Command
{
    protected $signature = 'db:backup {--report-after=14 : Laporkan cadangan yang lebih tua dari sekian hari (tanpa menghapus)} {--connection= : Koneksi database (bawaan: koneksi utama)}';

    protected $description = 'Cadangkan database ke disk privat, periksa hasilnya, salin ke luar server, dan laporkan cadangan lama tanpa menghapusnya';

    public function handle(): int
    {
        $disk = Storage::disk('local');
        $name = 'backups/lms-'.now()->format('Ymd-His');

        $connection = $this->option('connection') ?: config('database.default');
        $config = config("database.connections.{$connection}");

        $stored = match ($config['driver']) {
            'mysql', 'mariadb' => $this->dumpMysql($config, $name),
            'sqlite' => $this->copySqlite($config, $name),
            default => null,
        };

        if ($stored === null) {
            $this->error("Driver {$config['driver']} belum didukung oleh db:backup, atau pencadangan gagal.");

            return self::FAILURE;
        }

        if (! $this->isIntact($disk->path($stored))) {
            $disk->delete($stored);
            $this->error('Cadangan gagal diperiksa (berkas terpotong atau rusak) dan dibuang. Cadangan sebelumnya tidak disentuh.');

            return self::FAILURE;
        }

        $this->info("Cadangan tersimpan dan lolos pemeriksaan: storage/app/private/{$stored}");
        $this->reportExpired($disk, (int) $this->option('report-after'));

        return $this->copyOffsite($disk, $stored) ? self::SUCCESS : self::FAILURE;
    }

    /** @param  array<string, mixed>  $config */
    private function dumpMysql(array $config, string $name): ?string
    {
        $binary = (string) config('database.dump_binary');
        $process = new Process([
            $binary, '--single-transaction', '--quick', '--no-tablespaces',
            '-h', (string) $config['host'], '-P', (string) $config['port'], '-u', (string) $config['username'], (string) $config['database'],
        ], null, ['MYSQL_PWD' => (string) ($config['password'] ?? '')]); // sandi lewat env agar tidak terlihat di daftar proses
        $process->setTimeout(3600);
        $process->disableOutput(); // hasil dialirkan ke berkas, tidak ditampung di memori

        $disk = Storage::disk('local');
        $disk->makeDirectory('backups');
        $path = "{$name}.sql.gz";
        $handle = gzopen($disk->path($path), 'wb9');
        if ($handle === false) {
            $this->error('Tidak dapat membuat berkas cadangan di storage/app/private/backups.');

            return null;
        }
        $errors = '';

        $process->run(function (string $type, string $buffer) use ($handle, &$errors): void {
            $type === Process::OUT ? gzwrite($handle, $buffer) : $errors .= $buffer;
        });
        gzclose($handle);

        if (! $process->isSuccessful()) {
            $disk->delete($path);
            $this->error('mysqldump gagal: '.trim($errors ?: 'perintah tidak ditemukan. Atur DB_DUMP_BINARY.'));

            return null;
        }

        return $path;
    }

    /** @param  array<string, mixed>  $config */
    private function copySqlite(array $config, string $name): ?string
    {
        if (! is_file((string) $config['database'])) {
            return null;
        }

        Storage::disk('local')->put($path = "{$name}.sqlite", (string) file_get_contents((string) $config['database']));

        return $path;
    }

    /** Dump MySQL harus diakhiri penanda selesai dan memuat tabel; berkas sqlite harus berkepala SQLite. */
    private function isIntact(string $file): bool
    {
        if (str_ends_with($file, '.sqlite')) {
            return is_string($head = file_get_contents($file, false, null, 0, 16)) && str_starts_with($head, 'SQLite format 3');
        }

        $handle = gzopen($file, 'rb');
        if ($handle === false) {
            return false;
        }
        $hasTable = false;
        $completed = false;
        while (($line = gzgets($handle)) !== false) {
            $hasTable = $hasTable || str_starts_with($line, 'CREATE TABLE');
            $completed = str_starts_with($line, '-- Dump completed');
        }
        gzclose($handle);

        return $hasTable && $completed;
    }

    /** Salinan di luar server agar cadangan selamat bila server itu sendiri hilang. Tidak diatur = dilewati dengan peringatan. */
    private function copyOffsite(Filesystem $local, string $stored): bool
    {
        $offsite = config('filesystems.backup_offsite_disk');
        if (! is_string($offsite) || $offsite === '') {
            $this->warn('BACKUP_OFFSITE_DISK belum diatur: cadangan hanya ada di server ini.');

            return true;
        }

        $stream = $local->readStream($stored);
        if ($stream === null || ! Storage::disk($offsite)->writeStream($stored, $stream)) {
            $this->error("Cadangan lokal aman, tetapi gagal disalin ke disk '{$offsite}'.");

            return false;
        }
        $this->info("Salinan luar server tersimpan di disk '{$offsite}'.");

        return true;
    }

    /** Hanya melapor. Menghapus cadangan lama butuh izin tertulis pemilik sistem. */
    private function reportExpired(Filesystem $disk, int $afterDays): void
    {
        $limit = now()->subDays($afterDays)->getTimestamp();
        $expired = collect($disk->files('backups'))
            ->filter(fn (string $file): bool => str_starts_with(basename($file), 'lms-') && $disk->lastModified($file) < $limit);

        if ($expired->isNotEmpty()) {
            $this->warn("{$expired->count()} cadangan lebih tua dari {$afterDays} hari (tidak dihapus, minta izin sebelum menghapus):");
            $expired->each(fn (string $file) => $this->line("  - {$file}"));
        }
    }
}
