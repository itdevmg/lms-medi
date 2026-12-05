<?php

declare(strict_types=1);

namespace App\Modules\Learning\Enums;

enum MaterialType: string
{
    case RichText = 'rich_text';
    case Pdf = 'pdf';
    case Video = 'video';
    case Document = 'document';
    case ExternalLink = 'external_link';
    case Attachment = 'attachment';

    public function label(): string
    {
        return match ($this) {
            self::RichText => 'Teks',
            self::Pdf => 'PDF',
            self::Video => 'Video (tautan)',
            self::Document => 'Dokumen',
            self::ExternalLink => 'Tautan eksternal',
            self::Attachment => 'Lampiran',
        };
    }

    /** Berkas yang diunggah ke storage privat (selain itu: teks atau tautan). */
    public function isFile(): bool
    {
        return in_array($this, [self::Pdf, self::Document, self::Attachment], true);
    }

    public function isLink(): bool
    {
        return in_array($this, [self::Video, self::ExternalLink], true);
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $case): array => ['value' => $case->value, 'label' => $case->label()], self::cases());
    }
}
