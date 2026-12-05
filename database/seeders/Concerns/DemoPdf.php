<?php

namespace Database\Seeders\Concerns;

/** Membuat PDF sederhana (teks Helvetica, A4 lanskap) untuk data contoh, tanpa pustaka tambahan. */
final class DemoPdf
{
    /** @param  list<array{0: string, 1: list<string>}>  $pages  daftar [judul, baris isi] */
    public static function make(array $pages): string
    {
        $objects = [1 => '<< /Type /Catalog /Pages 2 0 R >>', 3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>', 4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>'];
        $kids = [];
        $next = 5;
        foreach ($pages as [$title, $lines]) {
            $stream = 'BT /F1 30 Tf 60 500 Td ('.self::escape($title).") Tj ET\n";
            foreach ($lines as $i => $line) {
                $stream .= 'BT /F2 18 Tf 60 '.(440 - $i * 30).' Td ('.self::escape($line).") Tj ET\n";
            }
            $content = $next++;
            $page = $next++;
            $objects[$content] = '<< /Length '.strlen($stream)." >>\nstream\n{$stream}endstream";
            $objects[$page] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 842 595] /Contents {$content} 0 R /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> >>";
            $kids[] = "{$page} 0 R";
        }
        $objects[2] = '<< /Type /Pages /Count '.count($kids).' /Kids ['.implode(' ', $kids).'] >>';
        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf."trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";
    }

    private static function escape(string $text): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    }
}
