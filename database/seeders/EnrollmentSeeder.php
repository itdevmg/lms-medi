<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\ClassRoom\Models\ClassRoom;
use App\Modules\Enrollment\Services\EnrollmentService;
use App\Modules\Organization\Models\Branch;
use App\Modules\Organization\Models\Organization;
use App\Modules\Organization\Models\StudentProfile;
use App\Modules\Organization\Models\StudyProgram;
use App\Modules\Role\Enums\BuiltInRole;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Mahasiswa contoh Mediterranean Bali (per cabang) dan peserta per class: aktif, satu permintaan join (Pending),
 * Idempoten dan tidak menghapus apa pun. Membutuhkan OrganizationSeeder,
 * DemoUserSeeder, DemoProfileSeeder, CourseSeeder + ClassSeeder, dan MediterraneanBaliCourseSeeder; bagian yang
 * bergantung pada data yang belum ada dilewati.
 */
class EnrollmentSeeder extends Seeder
{
    /** @var array<string, array{0: string, 1: string, 2: string, 3: string}> email => [nama, cabang, program studi, NIM] */
    private const STUDENTS = [
        'made.ayu@example.com' => ['Made Ayu Pratiwi', 'DPS', 'PHT', '2026001002'],
        'putu.gede@example.com' => ['Putu Gede Arta', 'DPS', 'TBG', '2026001003'],
        'kadek.sari@example.com' => ['Kadek Sari Dewi', 'DPS', 'SPA', '2026001004'],
        'nyoman.adi@example.com' => ['Nyoman Adi Wirawan', 'UBD', 'PHT', '2026002001'],
        'komang.tri@example.com' => ['Komang Tri Utami', 'UBD', 'SPA', '2026002002'],
        'ketut.bagus@example.com' => ['Ketut Bagus Surya', 'UBD', 'TBG', '2026002003'],
    ];

    /** @var list<array{0: string, 1: string, 2: list<string>}> [kode course, nama class, email peserta aktif] */
    private const ROSTER = [
        ['PHT101', 'Kelas A Denpasar', ['student@example.com', 'made.ayu@example.com', 'putu.gede@example.com']],
        ['HSK101', 'Kelas A Denpasar', ['student@example.com', 'made.ayu@example.com']],
        ['TBG101', 'Kelas A Denpasar', ['putu.gede@example.com']],
        ['PHT101', 'Kelas A Ubud', ['nyoman.adi@example.com', 'ketut.bagus@example.com']],
        ['SPA102', 'Kelas A Ubud', ['komang.tri@example.com', 'nyoman.adi@example.com']],
    ];

    public function run(): void
    {
        $actor = User::query()->where('email', DemoUserSeeder::ACCOUNTS['admin_branch']['email'])->first();
        $campus = Organization::query()->where('code', 'UNI')->first();
        if ($actor === null || $campus === null) {
            return;
        }

        DB::transaction(function () use ($actor, $campus): void {
            $this->students($campus);

            foreach (self::ROSTER as [$courseCode, $className, $emails]) {
                $class = ClassRoom::query()->where('name', $className)->whereHas('course', fn ($q) => $q->where('code', $courseCode))->first();
                $ids = array_values(User::query()->whereIn('email', $emails)->pluck('id')->map(fn ($id): int => (int) $id)->all());
                if ($class !== null && $ids !== []) {
                    app(EnrollmentService::class)->enroll($class, $ids, $actor);
                }
            }

        });
    }

    private function students(Organization $campus): void
    {
        foreach (self::STUDENTS as $email => [$name, $branchCode, $programCode, $nim]) {
            $program = StudyProgram::query()->where('code', $programCode)->first();
            $branch = Branch::query()->where('organization_id', $campus->id)->where('code', $branchCode)->first();
            if ($program === null || $branch === null) {
                continue;
            }

            $user = User::updateOrCreate(['email' => $email], ['name' => $name, 'password' => config('seeding.demo_password')]);
            $user->syncRoles([BuiltInRole::Student->value]);

            StudentProfile::updateOrCreate(
                ['user_id' => $user->id],
                ['nim' => $nim, 'study_program_id' => $program->id, 'cohort_year' => 2026, 'organization_id' => $campus->id, 'branch_id' => $branch->id],
            );
        }
    }
}
