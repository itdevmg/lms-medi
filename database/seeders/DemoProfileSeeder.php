<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Organization\Models\Branch;
use App\Modules\Organization\Models\InstructorProfile;
use App\Modules\Organization\Models\Organization;
use App\Modules\Organization\Models\StudentProfile;
use App\Modules\Organization\Models\StudyProgram;
use App\Modules\Organization\Models\UserScope;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Profil dan cakupan data untuk akun demo. Idempoten (kunci: user) dan tidak menghapus apa pun.
 * Membutuhkan DemoUserSeeder dan OrganizationSeeder; bagian yang bergantung pada data yang belum ada dilewati.
 */
class DemoProfileSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $program = StudyProgram::query()->where('code', 'PHT')->first();
            $campus = Organization::query()->where('code', 'UNI')->first();
            $branch = Branch::query()->where('code', 'DPS')->first();

            $student = $this->demoUser('student');
            if ($student !== null && $program !== null) {
                StudentProfile::updateOrCreate(
                    ['user_id' => $student->id],
                    ['nim' => '2026001001', 'study_program_id' => $program->id, 'cohort_year' => 2026, 'organization_id' => $program->organization_id, 'branch_id' => $branch?->id],
                );
            }

            // Dosen terikat ke organisasi (bukan cabang): satu dosen dapat ditugaskan mengajar di beberapa cabang.
            foreach (['instructor' => '198001012010011001', 'instructor_ubud' => '198505052012011002'] as $key => $nip) {
                $instructor = $this->demoUser($key);
                if ($instructor !== null && $campus !== null) {
                    InstructorProfile::updateOrCreate(
                        ['user_id' => $instructor->id],
                        ['employee_number' => $nip, 'organization_id' => $campus->id, 'branch_id' => null],
                    );
                }
            }

            // Admin Pusat demo: seluruh cabang pada organisasi kampus (cabang kosong = seluruh organisasi).
            $adminCentral = $this->demoUser('admin_central');
            if ($adminCentral !== null && $campus !== null) {
                UserScope::updateOrCreate(['user_id' => $adminCentral->id, 'organization_id' => $campus->id, 'branch_id' => null]);
            }

            // Admin Cabang demo: hanya cabang Denpasar pada organisasi kampus.
            $adminBranch = $this->demoUser('admin_branch');
            if ($adminBranch !== null && $campus !== null && $branch !== null) {
                UserScope::updateOrCreate(['user_id' => $adminBranch->id, 'organization_id' => $campus->id, 'branch_id' => $branch->id]);
            }
        });
    }

    private function demoUser(string $key): ?User
    {
        return User::query()->where('email', DemoUserSeeder::ACCOUNTS[$key]['email'])->first();
    }
}
