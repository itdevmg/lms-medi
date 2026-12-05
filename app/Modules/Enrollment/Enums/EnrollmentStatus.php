<?php

declare(strict_types=1);

namespace App\Modules\Enrollment\Enums;

/**
 * Status keikutsertaan peserta pada class. Aturan peralihan, penghitung kursi, dan gerbang akses ada di sini
 * (satu sumber kebenaran); tampilan (warna/badge) dipetakan di frontend.
 */
enum EnrollmentStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Completed = 'completed';
    case Dropped = 'dropped';
    case Suspended = 'suspended';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu persetujuan',
            self::Active => 'Aktif',
            self::Completed => 'Selesai',
            self::Dropped => 'Keluar',
            self::Suspended => 'Ditangguhkan',
        };
    }

    /** @return list<self> status tujuan yang sah dari status ini */
    public function transitions(): array
    {
        return match ($this) {
            self::Pending => [self::Active, self::Dropped],
            self::Active => [self::Completed, self::Suspended, self::Dropped],
            self::Suspended => [self::Active, self::Dropped],
            self::Dropped => [self::Active],
            self::Completed => [],
        };
    }

    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->transitions(), true);
    }

    /** Hanya peserta aktif yang boleh MENGERJAKAN (kumpul tugas, quiz). */
    public function grantsAccess(): bool
    {
        return $this === self::Active;
    }

    /** Boleh MEMBACA materi/riwayat: aktif dan selesai (pindah semester atau selesai tidak menutup akses lama). */
    public function grantsReading(): bool
    {
        return $this === self::Active || $this === self::Completed;
    }

    /** Status yang menghabiskan kapasitas class. */
    public function occupiesSeat(): bool
    {
        return in_array($this, self::seatStatuses(), true);
    }

    /** @return list<self> */
    public static function seatStatuses(): array
    {
        return [self::Active, self::Suspended];
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $case): array => ['value' => $case->value, 'label' => $case->label()], self::cases());
    }
}
