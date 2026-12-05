<?php

namespace Database\Seeders;

use App\Modules\Academic\Models\AcademicYear;
use App\Modules\Academic\Models\Semester;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Tahun akademik dan semester contoh. Idempoten (kunci: nama) dan tidak mengubah status aktif
 * (pengaktifan dilakukan dari UI agar sama dengan alur sebenarnya).
 */
class AcademicPeriodSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $year = AcademicYear::updateOrCreate(
                ['name' => '2026/2027'],
                ['start_date' => '2026-08-01', 'end_date' => '2027-07-31'],
            );

            Semester::updateOrCreate(
                ['academic_year_id' => $year->id, 'name' => 'Ganjil'],
                ['start_date' => '2026-08-01', 'end_date' => '2027-01-31'],
            );
            Semester::updateOrCreate(
                ['academic_year_id' => $year->id, 'name' => 'Genap'],
                ['start_date' => '2027-02-01', 'end_date' => '2027-07-31'],
            );
        });
    }
}
