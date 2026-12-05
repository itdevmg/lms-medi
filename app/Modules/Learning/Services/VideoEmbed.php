<?php

declare(strict_types=1);

namespace App\Modules\Learning\Services;

/**
 * Mengubah tautan video YouTube (host tepercaya) (config learning.video_hosts) menjadi URL embed.
 * Fungsi murni tanpa I/O; null berarti host/format tidak didukung.
 */
final class VideoEmbed
{
    public function isAllowedHost(string $url): bool
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        return $host !== '' && in_array($host, config('learning.video_hosts', []), true);
    }

    public function resolve(string $url): ?string
    {
        if (! $this->isAllowedHost($url) || parse_url($url, PHP_URL_SCHEME) !== 'https') {
            return null;
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $path = (string) parse_url($url, PHP_URL_PATH);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        return match (true) {
            $host === 'youtu.be' => $this->youtube(ltrim($path, '/')),
            str_ends_with($host, 'youtube.com') => $this->youtube($query['v'] ?? (preg_match('#^/embed/([\w-]+)#', $path, $m) ? $m[1] : '')),
            default => null,
        };
    }

    private function youtube(mixed $id): ?string
    {
        return is_string($id) && preg_match('/^[\w-]{6,20}$/', $id) === 1
            ? "https://www.youtube.com/embed/{$id}"
            : null;
    }
}
