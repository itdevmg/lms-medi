<?php

declare(strict_types=1);

namespace App\Modules\Question\Enums;

enum QuestionType: string
{
    case MultipleChoice = 'multiple_choice';
    case TrueFalse = 'true_false';
    case ShortAnswer = 'short_answer';
    case Essay = 'essay';

    public function label(): string
    {
        return match ($this) {
            self::MultipleChoice => 'Pilihan ganda',
            self::TrueFalse => 'Benar/Salah',
            self::ShortAnswer => 'Isian singkat',
            self::Essay => 'Esai',
        };
    }

    /** Jawaban peserta berupa pilihan (option_id); selain itu berupa teks. */
    public function picksOption(): bool
    {
        return $this === self::MultipleChoice || $this === self::TrueFalse;
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $case): array => ['value' => $case->value, 'label' => $case->label()], self::cases());
    }
}
