<?php

declare(strict_types=1);

namespace App\Modules\Course\Enums;

enum CourseStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Published => 'Published',
            self::Archived => 'Archived',
        };
    }

    /** Peralihan yang diizinkan: Draft→Published/Archived, Published→Archived, Archived→Draft. */
    public function canBecome(self $next): bool
    {
        return match ($this) {
            self::Draft => in_array($next, [self::Published, self::Archived], true),
            self::Published => $next === self::Archived,
            self::Archived => $next === self::Draft,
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
