<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Academic\Models\Semester;
use App\Modules\ClassRoom\Models\ClassRoom;
use App\Modules\Cohort\Models\Cohort;
use App\Modules\Cohort\Services\CohortProvisioning;
use App\Modules\Course\Models\Course;
use App\Modules\Curriculum\Models\CurriculumItem;
use App\Modules\Organization\Models\Branch;
use App\Modules\Organization\Models\Organization;
use App\Modules\Organization\Models\StudyProgram;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Rombongan D3 Perhotelan 2026 Denpasar, paket matkul semester Ganjil (4 matkul), lalu daftar ulang otomatis.
 * Class "Kelas A Denpasar" yang sudah ada untuk matkul paket ditautkan ke rombongan (bukan dibuat ganda).
 * Idempoten dan tidak menghapus apa pun. Membutuhkan OrganizationSeeder, MediterraneanBaliCourseSeeder, AcademicPeriodSeeder,
 * DemoUserSeeder, dan DemoProfileSeeder/EnrollmentSeeder; bagian yang bergantung pada data yang belum ada dilewati.
 */
class CohortSeeder extends Seeder
{
    private const COURSES = ['PHT101', 'PHT102', 'HSK101', 'ENG101'];

    public function run(): void
    {
        $campus = Organization::query()->where('code', 'UNI')->first();
        $program = StudyProgram::query()->where('code', 'PHT')->first();
        $branch = $campus === null ? null : Branch::query()->where('organization_id', $campus->id)->where('code', 'DPS')->first();
        $semester = Semester::query()->where('name', 'Ganjil')->first();
        $actor = User::query()->where('email', DemoUserSeeder::ACCOUNTS['admin_branch']['email'])->first();
        if ($campus === null || $program === null || $branch === null || $semester === null || $actor === null) {
            return;
        }

        DB::transaction(function () use ($campus, $program, $branch, $semester, $actor): void {
            $cohort = Cohort::query()->firstOrNew(['study_program_id' => $program->id, 'cohort_year' => 2026, 'branch_id' => $branch->id]);
            $cohort->forceFill(['organization_id' => $campus->id, 'name' => "{$program->name} 2026 — {$branch->name}"])->save();

            foreach (Course::query()->whereIn('code', self::COURSES)->get() as $course) {
                CurriculumItem::query()->firstOrCreate(
                    ['study_program_id' => $program->id, 'semester_id' => $semester->id, 'course_id' => $course->id],
                    ['organization_id' => $campus->id],
                );

                // Class demo yang sudah ada untuk matkul ini di cabang rombongan menjadi class rombongan.
                ClassRoom::query()->where('course_id', $course->id)->where('branch_id', $branch->id)->where('name', 'Kelas A Denpasar')->whereNull('cohort_id')
                    ->update(['cohort_id' => $cohort->id]);
            }

            app(CohortProvisioning::class)->provision($cohort, $semester, $actor);
        });
    }
}
