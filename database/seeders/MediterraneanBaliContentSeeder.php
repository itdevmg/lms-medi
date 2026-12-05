<?php

namespace Database\Seeders;

use App\Modules\Course\Models\Course;
use App\Modules\Learning\Enums\MaterialType;
use App\Modules\Learning\Models\LearningMaterial;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Learning\Services\HtmlSanitizer;
use Database\Seeders\Concerns\DemoPdf;
use Database\Seeders\Concerns\SeedsLearningContent;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Konten contoh (modul, lesson, materi teks) untuk course kampus Mediterranean Bali. Idempoten (kunci: induk + judul),
 * urutan tetap, dan tidak menghapus apa pun. Membutuhkan MediterraneanBaliCourseSeeder; course yang belum ada dilewati.
 */
class MediterraneanBaliContentSeeder extends Seeder
{
    use SeedsLearningContent;

    /**
     * Kode course => modul => lesson => daftar [judul materi, isi HTML].
     *
     * @var array<string, array<string, array<string, list<array{0: string, 1: string}>>>>
     */
    private const CURRICULUM = [
        'PHT101' => [
            'Industri Perhotelan' => [
                'Klasifikasi hotel' => [
                    ['Jenis dan bintang hotel', '<p>Hotel dikelompokkan menurut <strong>lokasi</strong>, <strong>ukuran</strong>, <strong>tujuan tamu</strong>, dan <strong>klasifikasi bintang</strong> (1–5).</p><ul><li>City hotel dan resort</li><li>Boutique hotel dan villa</li><li>Hotel bisnis dan hotel bandara</li></ul>'],
                ],
                'Departemen hotel' => [
                    ['Rooms division dan food and beverage division', '<p>Operasional hotel dibagi menjadi <em>rooms division</em> (front office, housekeeping) dan <em>food and beverage division</em> (kitchen, service).</p>'],
                ],
            ],
            'Etika Pelayanan' => [
                'Grooming dan sikap profesional' => [
                    ['Standar penampilan staf', '<p>Penampilan rapi, seragam bersih, nametag terpasang, dan sikap ramah adalah standar dasar setiap staf hotel.</p>'],
                    ['Salam dan komunikasi dengan tamu', '<p>Sapa tamu dengan <strong>senyum, kontak mata, dan salam</strong> sesuai waktu. Gunakan nama tamu bila diketahui.</p>'],
                ],
            ],
        ],
        'PHT102' => [
            'Reservasi dan Kedatangan Tamu' => [
                'Proses reservasi' => [
                    ['Alur reservasi kamar', '<ol><li>Terima permintaan (telepon, email, OTA)</li><li>Periksa ketersediaan</li><li>Konfirmasi tarif dan syarat</li><li>Catat jaminan dan kirim konfirmasi</li></ol>'],
                ],
                'Check-in' => [
                    ['Prosedur check-in', '<p>Verifikasi identitas, cocokkan reservasi, jelaskan fasilitas, serahkan kunci kamar, dan antar tamu atau panggil bell service.</p>'],
                ],
            ],
            'Check-out dan Penanganan Keluhan' => [
                'Check-out' => [
                    ['Prosedur check-out', '<p>Periksa folio, konfirmasi tagihan tambahan, terima pembayaran, dan ucapkan terima kasih.</p>'],
                ],
                'Penanganan keluhan' => [
                    ['Metode LEARN', '<p><strong>L</strong>isten, <strong>E</strong>mpathize, <strong>A</strong>pologize, <strong>R</strong>esolve, <strong>N</strong>otify.</p>'],
                ],
            ],
        ],
        'HSK101' => [
            'Pengenalan Housekeeping' => [
                'Peran departemen housekeeping' => [
                    ['Struktur dan tugas housekeeping', '<p>Departemen housekeeping menjaga <strong>kebersihan, kerapian, dan kenyamanan</strong> kamar serta area publik.</p><ul><li>Executive housekeeper</li><li>Floor supervisor</li><li>Room attendant dan public area attendant</li></ul>'],
                ],
                'Peralatan dan bahan pembersih' => [
                    ['Trolley dan perlengkapan kerja', '<p>Trolley housekeeping berisi linen, amenities, bahan pembersih, dan kantong sampah. Susun rapi sebelum mulai bertugas.</p>'],
                ],
            ],
            'Prosedur Pembersihan Kamar' => [
                'Membersihkan kamar tamu' => [
                    ['Urutan pembersihan kamar', '<ol><li>Ketuk dan umumkan "Housekeeping"</li><li>Buka tirai dan ventilasi, kumpulkan sampah</li><li>Rapikan tempat tidur dan ganti linen</li><li>Bersihkan kamar mandi</li><li>Debu, vakum, dan periksa akhir</li></ol>'],
                ],
                'Keselamatan kerja' => [
                    ['Bahan kimia dan postur kerja', '<p>Baca label bahan kimia, gunakan sarung tangan, dan angkat beban dengan postur punggung lurus.</p>'],
                ],
            ],
        ],
        'TBG101' => [
            'Dapur yang Aman dan Bersih' => [
                'Sanitasi dan higiene' => [
                    ['Higiene pribadi di dapur', '<p>Cuci tangan dengan benar, rambut tertutup, kuku pendek, dan jangan memasak saat sakit.</p>'],
                ],
                'Keselamatan dapur' => [
                    ['Pisau, api, dan lantai licin', '<p>Gunakan pisau tajam dengan benar, jauhkan bahan mudah terbakar dari api, dan segera keringkan lantai yang basah.</p>'],
                ],
            ],
            'Teknik Dasar Memasak' => [
                'Metode memasak' => [
                    ['Panas kering dan panas basah', '<p>Panas kering: <em>roasting, grilling, sautéing</em>. Panas basah: <em>boiling, steaming, poaching</em>.</p>'],
                ],
                'Potongan dasar' => [
                    ['Julienne, brunoise, dan dice', '<p>Potongan yang seragam membuat matang merata dan tampilan hidangan konsisten.</p>'],
                ],
            ],
        ],
        'SPA101' => [
            'Tubuh Manusia dan Terapi Spa' => [
                'Sistem otot dan rangka' => [
                    ['Otot utama yang dipijat', '<p>Kenali otot punggung, bahu, leher, dan tungkai agar tekanan pijatan tepat dan aman.</p>'],
                ],
                'Kulit dan sirkulasi' => [
                    ['Struktur kulit dan sirkulasi darah', '<p>Kulit tersusun atas epidermis, dermis, dan hipodermis. Pijatan membantu melancarkan sirkulasi dan relaksasi.</p>'],
                ],
            ],
        ],
        'SPA102' => [
            'Dasar Body Massage' => [
                'Gerakan dasar' => [
                    ['Effleurage, petrissage, dan friction', '<p>Tiga gerakan dasar: <strong>effleurage</strong> (mengusap), <strong>petrissage</strong> (meremas), <strong>friction</strong> (menggosok).</p>'],
                ],
                'Kontraindikasi' => [
                    ['Kondisi yang tidak boleh dipijat', '<p>Demam, luka terbuka, infeksi kulit, dan kehamilan trimester awal perlu pertimbangan khusus. Lakukan konsultasi sebelum treatment.</p>'],
                ],
            ],
            'Aromaterapi' => [
                'Minyak esensial' => [
                    ['Lavender, peppermint, dan lemongrass', '<p>Minyak esensial harus diencerkan dalam carrier oil. Tanyakan alergi tamu sebelum memakainya.</p>'],
                ],
                'Etika terapis' => [
                    ['Privasi dan kenyamanan tamu', '<p>Jaga privasi dengan draping yang benar, jelaskan tindakan, dan minta umpan balik tekanan pijatan.</p>'],
                ],
            ],
        ],
        'ENG101' => [
            'Percakapan Layanan Tamu' => [
                'Menyapa dan menawarkan bantuan' => [
                    ['Frasa dasar', '<p>"Good morning, welcome to our hotel." · "How may I assist you?" · "May I have your name, please?"</p>'],
                ],
                'Memberi petunjuk arah' => [
                    ['Giving directions', '<p>"The restaurant is on the ground floor, next to the lobby." · "Please take the lift to the third floor."</p>'],
                ],
            ],
        ],
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            $html = app(HtmlSanitizer::class);

            foreach (self::CURRICULUM as $code => $modules) {
                $course = Course::query()->where('code', $code)->first();
                if ($course !== null) {
                    $this->seedCourse($course, $modules, $html);
                }
            }

            $this->seedMedia();
        });
    }

    /** Contoh video YouTube (embed) dan PDF bermateri banyak halaman pada PHT101, lesson "Klasifikasi hotel". */
    private function seedMedia(): void
    {
        $course = Course::query()->where('code', 'PHT101')->first();
        $lesson = $course === null ? null : Lesson::query()->where('title', 'Klasifikasi hotel')->whereHas('courseModule', fn ($q) => $q->where('course_id', $course->id))->first();
        if ($lesson === null) {
            return;
        }

        $this->material($lesson, MaterialType::Video, 'Video pengantar klasifikasi hotel', 2, true, ['url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ']);

        $disk = (string) config('learning.disk');
        $path = "courses/{$course->id}/materials/demo-klasifikasi-hotel.pdf";
        $pdf = DemoPdf::make([
            ['Klasifikasi Hotel', ['Hotel dikelompokkan menurut lokasi, ukuran,', 'tujuan tamu, dan klasifikasi bintang (1-5).']],
            ['Berdasarkan Lokasi', ['- City hotel', '- Resort dan villa', '- Hotel bandara']],
            ['Berdasarkan Bintang', ['Bintang 1-2: layanan dasar', 'Bintang 3-4: fasilitas menengah-lengkap', 'Bintang 5: layanan dan fasilitas terlengkap']],
        ]);
        Storage::disk($disk)->put($path, $pdf);
        $this->upsert(
            LearningMaterial::class,
            ['lesson_id' => $lesson->id, 'title' => 'PPT - Klasifikasi hotel.pdf'],
            ['type' => MaterialType::Pdf],
            ['position' => 3, 'is_published' => true, 'class_id' => null, 'disk' => $disk, 'path' => $path, 'original_name' => 'PPT - Klasifikasi hotel.pdf', 'mime_type' => 'application/pdf', 'size_bytes' => strlen($pdf)],
        );
    }

    /** @param  array<string, array<string, list<array{0: string, 1: string}>>>  $modules */
    private function seedCourse(Course $course, array $modules, HtmlSanitizer $html): void
    {
        $modulePosition = 0;
        foreach ($modules as $moduleTitle => $lessons) {
            $module = $this->module($course, $moduleTitle, '', ++$modulePosition, true);

            $lessonPosition = 0;
            foreach ($lessons as $lessonTitle => $materials) {
                $lesson = $this->lesson($module, $lessonTitle, ++$lessonPosition, true);

                foreach ($materials as $index => [$title, $body]) {
                    $this->material($lesson, MaterialType::RichText, $title, $index + 1, true, ['body' => $html->clean($body)]);
                }
            }
        }
    }
}
