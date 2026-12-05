<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Storage;

/** Berkas sqlite sungguhan (berkepala "SQLite format 3"), seperti database yang dicadangkan. */
function realSqlite(): string
{
    $file = tempnam(sys_get_temp_dir(), 'bk');
    $pdo = new PDO('sqlite:'.$file);
    $pdo->exec('create table t (id integer)');
    $pdo = null;

    return $file;
}

it('backs up a sqlite database to the private disk and never deletes old backups', function (): void {
    $dbFile = realSqlite();
    config(['database.connections.bk' => ['driver' => 'sqlite', 'database' => $dbFile]]);
    Storage::fake('local');
    Storage::disk('local')->put('backups/lms-20200101-000000.sqlite', 'lama');
    Storage::disk('local')->put('backups/catatan-manual.txt', 'bukan cadangan');
    touch(Storage::disk('local')->path('backups/lms-20200101-000000.sqlite'), now()->subDays(30)->getTimestamp());
    touch(Storage::disk('local')->path('backups/catatan-manual.txt'), now()->subDays(30)->getTimestamp());

    $this->artisan('db:backup', ['--report-after' => 14, '--connection' => 'bk'])->assertSuccessful();

    $files = Storage::disk('local')->files('backups');
    expect($files)->toHaveCount(3)
        ->and(Storage::disk('local')->exists('backups/lms-20200101-000000.sqlite'))->toBeTrue() // kedaluwarsa hanya dilaporkan
        ->and(Storage::disk('local')->exists('backups/catatan-manual.txt'))->toBeTrue(); // berkas lain tidak disentuh
    $new = collect($files)->first(fn (string $f) => str_ends_with($f, '.sqlite') && ! str_contains($f, '2020'));
    expect(Storage::disk('local')->get($new))->toBe(file_get_contents($dbFile));
    unlink($dbFile);
});

it('discards a backup that fails the integrity check and keeps earlier ones', function (): void {
    $dbFile = tempnam(sys_get_temp_dir(), 'bk');
    file_put_contents($dbFile, 'bukan-sqlite');
    config(['database.connections.bk' => ['driver' => 'sqlite', 'database' => $dbFile]]);
    Storage::fake('local');
    Storage::disk('local')->put('backups/lms-20990101-000000.sqlite', 'cadangan-sebelumnya');

    $this->artisan('db:backup', ['--connection' => 'bk'])->assertFailed();

    expect(Storage::disk('local')->files('backups'))->toBe(['backups/lms-20990101-000000.sqlite']);
    unlink($dbFile);
});

it('copies a verified backup to the off-site disk and fails loudly when that copy is impossible', function (): void {
    $dbFile = realSqlite();
    config(['database.connections.bk' => ['driver' => 'sqlite', 'database' => $dbFile], 'filesystems.backup_offsite_disk' => 'offsite']);
    Storage::fake('local');
    Storage::fake('offsite');

    $this->artisan('db:backup', ['--connection' => 'bk'])->assertSuccessful();
    $stored = Storage::disk('local')->files('backups')[0];
    expect(Storage::disk('offsite')->exists($stored))->toBeTrue();

    // Disk luar tidak terdefinisi: cadangan lokal tetap ada, tetapi perintah gagal agar terlihat di jadwal.
    config(['filesystems.backup_offsite_disk' => 'tidak-ada']);
    expect(fn () => $this->artisan('db:backup', ['--connection' => 'bk'])->run())->toThrow(InvalidArgumentException::class);
    unlink($dbFile);
});

it('fails clearly when mysqldump is not available', function (): void {
    config(['database.connections.my' => ['driver' => 'mysql', 'host' => '127.0.0.1', 'port' => 3306, 'database' => 'x', 'username' => 'u', 'password' => '']]);
    putenv('DB_DUMP_BINARY=perintah-yang-tidak-ada-123');
    Storage::fake('local');

    $this->artisan('db:backup', ['--connection' => 'my'])->assertFailed();
    expect(Storage::disk('local')->files('backups'))->toBe([]);
    putenv('DB_DUMP_BINARY');
});
