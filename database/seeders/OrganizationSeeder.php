<?php

namespace Database\Seeders;

use App\Modules\Organization\Enums\Degree;
use App\Modules\Organization\Models\Branch;
use App\Modules\Organization\Models\Organization;
use App\Modules\Organization\Models\StudyProgram;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Struktur organisasi contoh untuk pengembangan. Idempoten (kunci: kode) dan tidak menghapus apa pun.
 * "Organisasi" = baris tabel `organizations`.
 *
 * Sistem ini khusus kampus Mediterranean Bali (mahasiswa, dosen, admin): satu organisasi dengan 5 cabang dan program
 * studi (tanpa fakultas/departemen, D99). Organisasi lain (onboarding staff) tidak lagi dipakai; data lamanya
 * dipensiunkan oleh RetireStaffDemoSeeder (soft delete).
 */
class OrganizationSeeder extends Seeder
{
    /** Kode `UNI` dipertahankan untuk kampus agar data demo yang sudah ada tetap valid. */
    private const CAMPUS_CODE = 'UNI';

    /** @var array<string, string> */
    private const BRANCHES = ['DPS' => 'Denpasar', 'BLI' => 'Bangli', 'BLL' => 'Buleleng', 'UBD' => 'Ubud', 'KRA' => 'Karangasem'];

    /** @var array<string, array{0: string, 1: Degree}> kode → [nama, jenjang] */
    private const PROGRAMS = [
        'PHT' => ['D3 Perhotelan', Degree::D3],
        'MPH' => ['D4 Manajemen Perhotelan', Degree::D4],
        'TBG' => ['D3 Tata Boga', Degree::D3],
        'SPA' => ['D3 Spa Therapy', Degree::D3],
        'TI' => ['Teknik Informatika', Degree::S1],
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            $campus = Organization::updateOrCreate(['code' => self::CAMPUS_CODE], ['name' => 'Mediterranean Bali']);

            foreach (self::BRANCHES as $code => $name) {
                Branch::updateOrCreate(['organization_id' => $campus->id, 'code' => $code], ['name' => $name]);
            }

            foreach (self::PROGRAMS as $code => [$name, $degree]) {
                StudyProgram::updateOrCreate(['code' => $code], ['organization_id' => $campus->id, 'name' => $name, 'degree' => $degree]);
            }
        });
    }
}
