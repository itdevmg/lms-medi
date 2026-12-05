<?php

namespace Database\Seeders;

use App\Modules\Course\Enums\CourseContext;
use App\Modules\Organization\Models\Organization;
use Database\Seeders\Concerns\SeedsCourses;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Kategori dan course contoh. Idempoten (kunci: slug / kode), tidak menghapus apa pun.
 */
class CourseSeeder extends Seeder
{
    use SeedsCourses;

    public function run(): void
    {
        DB::transaction(function (): void {
            $it = $this->category('teknologi-informasi', 'Teknologi Informasi');

            $campus = Organization::query()->where('code', 'UNI')->first();

            $this->course('IF101', 'Algoritma dan Pemrograman', CourseContext::Academic, $it, $campus);
        });
    }
}
