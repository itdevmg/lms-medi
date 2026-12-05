<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Role\Enums\BuiltInRole;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     *
     * Akun admin awal untuk development. Kredensial dapat dioverride lewat
     * SEED_ADMIN_EMAIL / SEED_ADMIN_PASSWORD; WAJIB diganti di production.
     */
    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);
        $this->guardProductionAdmin();

        $user = User::updateOrCreate(
            ['email' => config('seeding.admin_email')],
            [
                'name' => 'Administrator',
                'password' => config('seeding.admin_password'),
            ],
        );
        // Di produksi password awal wajib diganti pada login pertama.
        if (app()->isProduction()) {
            $user->forceFill(['must_change_password' => true])->save();
        }

        $user->syncRoles([BuiltInRole::SuperAdmin->value]);

        if (app()->environment(['local', 'staging'])) {
            $this->call([
                RetireStaffDemoSeeder::class,
                DemoUserSeeder::class,
                OrganizationSeeder::class,
                DemoProfileSeeder::class,
                AcademicPeriodSeeder::class,
                CourseSeeder::class,
                ClassSeeder::class,
                LearningContentSeeder::class,
                MediterraneanBaliCourseSeeder::class,
                MediterraneanBaliContentSeeder::class,
                EnrollmentSeeder::class,
                CohortSeeder::class,
                AssignmentSeeder::class,
                QuizSeeder::class,
                GradingSeeder::class,
                ProgressSeeder::class,
            ]);
        }
    }

    /** Produksi dilarang memakai akun admin bawaan: kredensial wajib diisi lewat env dan bukan nilai contoh. */
    private function guardProductionAdmin(): void
    {
        if (! app()->isProduction()) {
            return;
        }

        $email = (string) config('seeding.admin_email');
        $password = (string) config('seeding.admin_password');
        $unsafe = $email === 'admin@gmail.com' || in_array($password, ['admin123', ''], true) || strlen($password) < 12;

        if ($unsafe) {
            throw new \RuntimeException('Produksi: isi SEED_ADMIN_EMAIL (bukan contoh) dan SEED_ADMIN_PASSWORD (min. 12 karakter, bukan bawaan) di .env sebelum db:seed.');
        }
    }
}
