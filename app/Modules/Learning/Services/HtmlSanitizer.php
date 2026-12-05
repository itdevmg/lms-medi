<?php

declare(strict_types=1);

namespace App\Modules\Learning\Services;

use HTMLPurifier;
use HTMLPurifier_Config;
use Illuminate\Support\Facades\File;

/**
 * Sanitasi HTML dari editor (D8a): allow-list tag di server sebelum disimpan. Skrip, atribut event,
 * gaya inline, dan skema selain https dibuang; tautan dibuka di tab baru dengan rel aman.
 */
final class HtmlSanitizer
{
    private const ALLOWED = 'p,br,strong,b,em,i,u,s,h2,h3,h4,ul,ol,li,blockquote,code,pre,a[href],table,thead,tbody,tr,th[colspan|rowspan],td[colspan|rowspan]';

    public function clean(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return null;
        }

        $clean = trim($this->purifier()->purify($html));

        return $clean === '' ? null : $clean;
    }

    private function purifier(): HTMLPurifier
    {
        $cache = storage_path('framework/cache/htmlpurifier');
        File::ensureDirectoryExists($cache);

        $config = HTMLPurifier_Config::createDefault();
        $config->set('Cache.SerializerPath', $cache);
        $config->set('HTML.Allowed', self::ALLOWED);
        $config->set('URI.AllowedSchemes', ['https' => true]);
        $config->set('HTML.TargetBlank', true);
        $config->set('HTML.Nofollow', true);
        $config->set('AutoFormat.RemoveEmpty', true);
        $config->set('Core.EscapeNonASCIICharacters', false);

        return new HTMLPurifier($config);
    }
}
