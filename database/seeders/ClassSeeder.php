<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Academic\Models\Semester;
use App\Modules\ClassRoom\Models\ClassRoom;
use App\Modules\Course\Models\Course;
use App\Modules\Organization\Models\Branch;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Class contoh. Idempoten (kunci: course + nama) dan tidak menghapus apa pun. Membutuhkan CourseSeeder,
 * AcademicPeriodSeeder, dan DemoUserSeeder; bagian yang bergantung pada data yang belum ada dilewati.
 */
class ClassSeeder extends Seeder
{
    public function run(): void
    {
        $instructor = User::query()->where('email', DemoUserSeeder::ACCOUNTS['instructor']['email'])->first();
        $instructorUbud = User::query()->where('email', DemoUserSeeder::ACCOUNTS['instructor_ubud']['email'])->first();
        if ($instructor === null) {
            return;
        }

        DB::transaction(function () use ($instructor, $instructorUbud): void {
            $semester = Semester::query()->where('name', 'Ganjil')->first();
            $academic = Course::query()->where('code', 'IF101')->first();
            $branch = Branch::query()->where('code', 'DPS')->first();

            if ($academic !== null && $semester !== null) {
                $class = ClassRoom::updateOrCreate(
                    ['course_id' => $academic->id, 'name' => 'Kelas A'],
                    ['semester_id' => $semester->id, 'capacity' => 40, 'organization_id' => $academic->organization_id, 'branch_id' => $branch?->id],
                );
                $class->instructors()->syncWithoutDetaching([$instructor->id]);
            }

            // Kelas kedua dari template yang sama, di cabang Ubud dengan instructor cabang itu.
            $ubud = Branch::query()->where('code', 'UBD')->first();
            if ($academic !== null && $semester !== null && $ubud !== null && $instructorUbud !== null) {
                $class = ClassRoom::updateOrCreate(
                    ['course_id' => $academic->id, 'name' => 'Kelas A Ubud'],
                    ['semester_id' => $semester->id, 'capacity' => 30, 'organization_id' => $academic->organization_id, 'branch_id' => $ubud->id],
                );
                $class->instructors()->syncWithoutDetaching([$instructorUbud->id]);
            }
        });
    }
}
