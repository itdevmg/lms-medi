<?php

namespace Database\Seeders;

use App\Modules\ClassRoom\Models\ClassRoom;
use App\Modules\Course\Models\Course;
use App\Modules\Learning\Enums\MaterialType;
use App\Modules\Learning\Services\HtmlSanitizer;
use Database\Seeders\Concerns\SeedsLearningContent;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Kerangka konten contoh (modul, lesson, materi teks/tautan/video; tanpa berkas biner) untuk course contoh.
 * Idempoten: kunci berdasarkan induk + judul, urutan tetap, dan tidak menghapus apa pun.
 */
class LearningContentSeeder extends Seeder
{
    use SeedsLearningContent;

    public function run(): void
    {
        $course = Course::query()->where('code', 'IF101')->first();
        if ($course === null) {
            return;
        }

        DB::transaction(function () use ($course): void {
            $html = app(HtmlSanitizer::class);

            $intro = $this->module($course, 'Pengantar Algoritma', 'Konsep dasar sebelum menulis program.', 1, true);
            $basics = $this->lesson($intro, 'Apa itu algoritma?', 1, true);
            $this->material($basics, MaterialType::RichText, 'Definisi algoritma', 1, true, [
                'body' => $html->clean('<h2>Algoritma</h2><p>Algoritma adalah <strong>urutan langkah</strong> yang jelas untuk menyelesaikan masalah.</p><ul><li>Input</li><li>Proses</li><li>Output</li></ul>'),
            ]);
            $this->material($basics, MaterialType::ExternalLink, 'Bacaan tambahan', 2, true, ['url' => 'https://developer.mozilla.org/id/']);
            $this->material($basics, MaterialType::Video, 'Video contoh', 3, true, ['url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ']);
            $this->material($basics, MaterialType::RichText, 'Catatan dosen (belum terbit)', 4, false, [
                'body' => $html->clean('<p>Draf materi yang belum dipublikasikan.</p>'),
            ]);

            // Materi lokal (M4b): tambahan khusus satu kelas; materi inti di atas dipakai semua kelas template.
            foreach (['Kelas A' => 'Catatan kelas Denpasar', 'Kelas A Ubud' => 'Catatan kelas Ubud'] as $className => $title) {
                $class = ClassRoom::query()->where('course_id', $course->id)->where('name', $className)->first();
                if ($class !== null) {
                    $this->material($basics, MaterialType::RichText, $title, 5, true, [
                        'body' => $html->clean("<p>Materi lokal untuk <strong>{$className}</strong>.</p>"),
                    ], $class->id);
                }
            }

            $flow = $this->lesson($intro, 'Diagram alir', 2, true);
            $this->material($flow, MaterialType::RichText, 'Simbol dasar diagram alir', 1, true, [
                'body' => $html->clean('<p>Terminator, proses, keputusan, dan input/output.</p>'),
            ]);

            $draft = $this->module($course, 'Struktur Kontrol (draf)', 'Belum diterbitkan.', 2, false);
            $this->lesson($draft, 'Percabangan', 1, false);
        });
    }
}
