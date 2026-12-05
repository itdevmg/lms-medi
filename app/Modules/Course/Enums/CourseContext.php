<?php

declare(strict_types=1);

namespace App\Modules\Course\Enums;

/** Konteks course. Sistem ini khusus kampus (Mediterranean Bali), sehingga hanya ada pembelajaran akademik. */
enum CourseContext: string
{
    case Academic = 'academic';

    public function label(): string
    {
        return match ($this) {
            self::Academic => 'Academic',
        };
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $case): array => ['value' => $case->value, 'label' => $case->label()], self::cases());
    }
}
