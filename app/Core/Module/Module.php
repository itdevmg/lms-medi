<?php

declare(strict_types=1);

namespace App\Core\Module;

use Illuminate\Support\Str;

/**
 * Base class untuk setiap modul di aplikasi.
 * Setiap modul mendefinisikan identitas domain, rute navigasi, dan perizinan.
 */
abstract class Module
{
    /**
     * Machine key untuk modul ini (misal: 'course', 'class', 'quiz').
     */
    abstract public function key(): string;

    /**
     * Nama modul yang ditampilkan di UI.
     */
    public function name(): string
    {
        return Str::headline($this->key());
    }

    /**
     * Deskripsi singkat fungsi modul.
     */
    public function description(): string
    {
        return '';
    }

    /**
     * Pengelompokan modul di menu/sidebar (misal: 'Content', 'Recruitment', 'Settings').
     */
    public function group(): string
    {
        return 'General';
    }

    /**
     * Urutan tampil di sidebar (angka lebih kecil tampil lebih dulu).
     */
    public function order(): int
    {
        return 100;
    }

    /**
     * Daftar hak akses/abilities yang disediakan modul ini.
     * Format: ['view' => 'View Course', 'create' => 'Create Course']
     *
     * @return array<string, string>
     */
    abstract public function abilities(): array;

    /**
     * Nama permission lengkap, format: '{module_key}.{ability}'.
     *
     * @return list<string>
     */
    public function permissions(): array
    {
        return array_map(
            fn (string $ability): string => $this->permission($ability),
            array_keys($this->abilities()),
        );
    }

    /**
     * Helper nama permission tunggal.
     */
    public function permission(string $ability): string
    {
        return "{$this->key()}.{$ability}";
    }

    /**
     * URL tujuan saat menu modul diklik di sidebar.
     * Kembalikan null jika modul tidak memiliki halaman mandiri.
     */
    public function navigation(): ?string
    {
        return null;
    }

    /**
     * Listener event milik modul (efek samping lintas modul, mis. hasil persetujuan).
     * Format: [EventClass::class => [ListenerClass::class | [ListenerClass::class, 'method'], ...]].
     *
     * @return array<class-string, list<class-string|array{0: class-string, 1: string}>>
     */
    public function listeners(): array
    {
        return [];
    }

    /**
     * Policy otorisasi milik modul. Format: [Model::class => Policy::class].
     *
     * @return array<class-string, class-string>
     */
    public function policies(): array
    {
        return [];
    }

    /**
     * Status apakah modul aktif atau tidak.
     */
    public function enabled(): bool
    {
        return true;
    }
}
