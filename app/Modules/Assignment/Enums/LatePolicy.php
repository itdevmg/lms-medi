<?php

declare(strict_types=1);

namespace App\Modules\Assignment\Enums;

/** Kebijakan pengumpulan setelah tenggat. Penalti diterapkan saat penilaian (M7); di sini hanya aturan terima/tolak. */
enum LatePolicy: string
{
    case Allow = 'allow';
    case Reject = 'reject';
    case Penalty = 'penalty';

    public function label(): string
    {
        return match ($this) {
            self::Allow => 'Terima (ditandai terlambat)',
            self::Reject => 'Tolak setelah tenggat',
            self::Penalty => 'Terima dengan penalti nilai',
        };
    }

    public function acceptsLate(): bool
    {
        return $this !== self::Reject;
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $case): array => ['value' => $case->value, 'label' => $case->label()], self::cases());
    }
}
