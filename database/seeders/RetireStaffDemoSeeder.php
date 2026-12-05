<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Course\Models\Course;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Organization\Models\InstructorProfile;
use App\Modules\Organization\Models\Organization;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Memensiunkan data demo onboarding staff setelah sistem dikhususkan untuk kampus (13 Nov 2026): course/class/enrollment
 * pelatihan staff, akun demo staff, serta organisasi non-kampus beserta departemen dan jabatannya.
 * Hanya SOFT DELETE (deleted_at); tidak ada baris yang dihapus permanen dan riwayat/nilai tidak disentuh. Idempoten.
 * Kampus (kode UNI) tidak pernah disentuh. Penerapan: php artisan db:seed --class=RetireStaffDemoSeeder.
 */
class RetireStaffDemoSeeder extends Seeder
{
    private const NON_CAMPUS = ['MEDI', 'LASOLAS', 'EWORK', 'LSP', 'MCORP'];

    public function run(): void
    {
        DB::transaction(function (): void {
            $orgIds = Organization::query()->whereIn('code', self::NON_CAMPUS)->pluck('id');

            // Course pelatihan staff (konteks lama) dan turunannya.
            $courseIds = DB::table('courses')->where('context', 'staff_training')->whereNull('deleted_at')->pluck('id');
            $classIds = DB::table('classes')->whereIn('course_id', $courseIds)->whereNull('deleted_at')->pluck('id');
            $now = now();
            DB::table('enrollments')->whereIn('class_id', $classIds)->whereNull('deleted_at')->update(['deleted_at' => $now]);
            DB::table('classes')->whereIn('id', $classIds)->update(['deleted_at' => $now]);
            DB::table('courses')->whereIn('id', $courseIds)->update(['deleted_at' => $now]);

            // Akun demo staff dan profilnya.
            $staff = User::query()->where('email', 'staff@example.com')->first();
            if ($staff !== null) {
                InstructorProfile::withoutGlobalScopes()->where('user_id', $staff->id)->get()->each->delete();
                $staff->delete();
            }

            // Organisasi non-kampus beserta departemen/jabatan.
            DB::table('departments')->whereIn('organization_id', $orgIds)->whereNull('deleted_at')->update(['deleted_at' => $now]); // model Department sudah dihapus; tabel dipertahankan
            DB::table('positions')->whereIn('organization_id', $orgIds)->whereNull('deleted_at')->update(['deleted_at' => $now]); // model Position sudah dihapus; tabel dipertahankan
            Organization::withoutGlobalScopes()->whereIn('id', $orgIds)->get()->each->delete();
        });
    }
}
