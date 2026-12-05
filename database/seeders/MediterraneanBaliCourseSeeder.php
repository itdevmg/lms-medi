<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Academic\Models\Semester;
use App\Modules\ClassRoom\Models\ClassRoom;
use App\Modules\Course\Enums\CourseContext;
use App\Modules\Course\Models\Course;
use App\Modules\Organization\Models\Branch;
use App\Modules\Organization\Models\Organization;
use Database\Seeders\Concerns\SeedsCourses;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Kurikulum contoh kampus Mediterranean Bali (perhotelan, tata graha/housekeeping, tata boga, spa): course template
 * pusat beserta kelas di cabang. Idempoten (kunci: kode course; course + nama kelas) dan tidak menghapus apa pun.
 * Membutuhkan OrganizationSeeder; kelas membutuhkan juga AcademicPeriodSeeder dan DemoUserSeeder (bagian yang
 * bergantung pada data yang belum ada dilewati).
 */
class MediterraneanBaliCourseSeeder extends Seeder
{
    use SeedsCourses;

    /** @var array<string, string> slug => nama */
    private const CATEGORIES = [
        'perhotelan' => 'Perhotelan',
        'tata-graha' => 'Tata Graha (Housekeeping)',
        'tata-boga' => 'Tata Boga',
        'spa-kebugaran' => 'Spa dan Kebugaran',
        'bahasa-pariwisata' => 'Bahasa Pariwisata',
    ];

    /** @var array<string, array{0: string, 1: string, 2: string}> kode => [judul, slug kategori, deskripsi] */
    private const COURSES = [
        'PHT101' => ['Pengantar Industri Perhotelan', 'perhotelan', 'Struktur, departemen, dan etika pelayanan di industri perhotelan.'],
        'PHT102' => ['Front Office Operations', 'perhotelan', 'Reservasi, check-in, check-out, dan penanganan tamu di meja depan.'],
        'PHT201' => ['Food and Beverage Service', 'perhotelan', 'Standar pelayanan makanan dan minuman di restoran dan banquet.'],
        'HSK101' => ['Dasar Housekeeping', 'tata-graha', 'Prosedur pembersihan kamar, area publik, dan standar kerapian.'],
        'HSK201' => ['Manajemen Linen dan Laundry', 'tata-graha', 'Pengelolaan linen, laundry hotel, dan pengendalian inventaris.'],
        'TBG101' => ['Dasar Pengolahan Makanan', 'tata-boga', 'Teknik dasar memasak, keselamatan dapur, dan sanitasi.'],
        'TBG102' => ['Pastry dan Bakery', 'tata-boga', 'Roti, kue, dan hidangan penutup dasar.'],
        'TBG201' => ['Masakan Nusantara dan Bali', 'tata-boga', 'Bumbu dasar dan hidangan khas Bali dan Nusantara.'],
        'SPA101' => ['Anatomi dan Fisiologi untuk Spa', 'spa-kebugaran', 'Dasar anatomi tubuh yang relevan bagi terapis spa.'],
        'SPA102' => ['Body Massage dan Aromaterapi', 'spa-kebugaran', 'Teknik massage dasar, penggunaan minyak esensial, dan etika terapis.'],
        'SPA201' => ['Perawatan Wajah dan Tubuh', 'spa-kebugaran', 'Prosedur perawatan wajah, body scrub, dan body wrap.'],
        'ENG101' => ['Bahasa Inggris untuk Perhotelan', 'bahasa-pariwisata', 'Percakapan layanan tamu dan korespondensi dasar.'],
    ];

    /** @var array<string, list<array{0: string, 1: string, 2: int}>> kode course => daftar [nama kelas, kode cabang, kapasitas] */
    private const CLASSES = [
        'PHT101' => [['Kelas A Denpasar', 'DPS', 40], ['Kelas A Ubud', 'UBD', 30]],
        'PHT102' => [['Kelas A Denpasar', 'DPS', 35]],
        'HSK101' => [['Kelas A Denpasar', 'DPS', 35], ['Kelas A Ubud', 'UBD', 30]],
        'TBG101' => [['Kelas A Denpasar', 'DPS', 30]],
        'SPA101' => [['Kelas A Ubud', 'UBD', 25]],
        'SPA102' => [['Kelas A Ubud', 'UBD', 25], ['Kelas A Denpasar', 'DPS', 25]],
        'ENG101' => [['Kelas A Denpasar', 'DPS', 40]],
    ];

    /** Dosen demo per cabang (kunci DemoUserSeeder::ACCOUNTS). */
    private const INSTRUCTOR_BY_BRANCH = ['DPS' => 'instructor', 'UBD' => 'instructor_ubud'];

    public function run(): void
    {
        $campus = Organization::query()->where('code', 'UNI')->first();
        if ($campus === null) {
            return;
        }

        DB::transaction(function () use ($campus): void {
            $created = [];
            foreach (self::CATEGORIES as $slug => $name) {
                $created[$slug] = $this->category($slug, $name);
            }

            foreach (self::COURSES as $code => [$title, $slug, $description]) {
                $this->course($code, $title, CourseContext::Academic, $created[$slug], $campus, $description);
            }

            $this->seedClasses($campus);
        });
    }

    private function seedClasses(Organization $campus): void
    {
        $semester = Semester::query()->where('name', 'Ganjil')->first();
        if ($semester === null) {
            return;
        }

        foreach (self::CLASSES as $courseCode => $classes) {
            $course = Course::query()->where('code', $courseCode)->first();
            if ($course === null) {
                continue;
            }

            foreach ($classes as [$name, $branchCode, $capacity]) {
                $branch = Branch::query()->where('organization_id', $campus->id)->where('code', $branchCode)->first();
                $instructor = $this->instructor($branchCode);
                if ($branch === null || $instructor === null) {
                    continue;
                }

                $class = ClassRoom::updateOrCreate(
                    ['course_id' => $course->id, 'name' => $name],
                    ['semester_id' => $semester->id, 'capacity' => $capacity, 'organization_id' => $campus->id, 'branch_id' => $branch->id],
                );
                $class->instructors()->syncWithoutDetaching([$instructor->id]);
            }
        }
    }

    private function instructor(string $branchCode): ?User
    {
        $key = self::INSTRUCTOR_BY_BRANCH[$branchCode] ?? null;

        return $key === null ? null : User::query()->where('email', DemoUserSeeder::ACCOUNTS[$key]['email'])->first();
    }
}
