<?php

namespace Database\Seeders;

use App\Core\Module\ModuleRegistry;
use App\Modules\Role\Enums\BuiltInRole;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    /** true = izin role bawaan selain Super Admin ditimpa ke matriks default. */
    protected bool $resetToDefaults = false;

    /**
     * Run the database seeds.
     *
     * Aman dijalankan ulang: permission default hanya ditambahkan (tidak pernah dicabut),
     * sehingga kustomisasi lewat UI tidak hilang. Super Admin selalu disinkronkan.
     * Batas: izin default yang sengaja dicabut lewat UI akan muncul lagi saat seeder dijalankan ulang.
     */
    public function run(): void
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();

        $all = collect(app(ModuleRegistry::class)->permissions())
            ->each(fn (string $permission) => Permission::findOrCreate($permission, 'web'));

        $registrar->forgetCachedPermissions();

        foreach (BuiltInRole::cases() as $builtIn) {
            $role = Role::findOrCreate($builtIn->value, 'web');

            if ($builtIn === BuiltInRole::SuperAdmin) {
                $role->syncPermissions($all);
            } elseif ($this->resetToDefaults) {
                $role->syncPermissions($this->defaultsFor($builtIn, $all->all()));
            } else {
                // Hanya menambah, tidak pernah mencabut: izin yang sudah dikustomisasi lewat UI tetap aman.
                $role->givePermissionTo($this->defaultsFor($builtIn, $all->all()));
            }
        }

        $registrar->forgetCachedPermissions();
    }

    /**
     * @param  array<int, string>  $all
     * @return list<string>
     */
    private function defaultsFor(BuiltInRole $role, array $all): array
    {
        $defaults = match ($role) {
            BuiltInRole::Instructor => ['dashboard.view', 'teaching.view', 'learning.view', 'learning.manage', 'enrollment.view', 'enrollment.update', 'assignment.view', 'assignment.create', 'assignment.update', 'assignment.delete', 'submission.review', 'question.view', 'question.create', 'question.update', 'question.delete', 'quiz.view', 'quiz.create', 'quiz.update', 'quiz.delete', 'attempt.review', 'grading.view', 'grading.manage', 'progress.view'],
            // Admin Pusat: pemegang kendali akademik Mediterranean Bali (seluruh cabang pada organisasinya, lewat user_scopes tanpa cabang):
            // kurikulum, matkul, materi, asesmen, class, rombongan, penugasan dosen, dan pendaftaran mahasiswa. Bukan pengelola sistem (itu Super Admin).
            BuiltInRole::AdminCentral => [
                'dashboard.view', 'organization.view',
                'academic.view', 'academic.create', 'academic.update', 'academic.delete',
                'curriculum.view', 'curriculum.create', 'curriculum.delete',
                'course.view', 'course.create', 'course.update', 'course.delete', 'course.publish', 'course.template',
                'learning.view', 'learning.manage', 'learning.manage_all',
                'question.view', 'question.create', 'question.update', 'question.delete',
                'quiz.view', 'quiz.create', 'quiz.update', 'quiz.delete',
                'assignment.view', 'assignment.create', 'assignment.update', 'assignment.delete',
                'submission.review', 'attempt.review', 'grading.view', 'progress.view',
                'class.view', 'class.create', 'class.update', 'class.delete', 'class.manage_all',
                'cohort.view', 'cohort.create', 'cohort.update', 'cohort.delete', 'cohort.provision',
                'enrollment.view', 'enrollment.create', 'enrollment.update',
            ],
            // Admin Cabang: mengelola class pada cabangnya; data selalu dibatasi cakupan (user_scopes).
            BuiltInRole::AdminBranch => ['dashboard.view', 'organization.view', 'academic.view', 'course.view', 'class.view', 'class.create', 'class.update', 'class.delete', 'learning.view', 'enrollment.view', 'enrollment.create', 'enrollment.update', 'assignment.view', 'assignment.create', 'assignment.update', 'assignment.delete', 'submission.review', 'quiz.view', 'quiz.create', 'quiz.update', 'quiz.delete', 'attempt.review', 'grading.view', 'progress.view', 'cohort.view', 'cohort.create', 'cohort.update', 'cohort.delete', 'cohort.provision', 'curriculum.view'],
            // Mahasiswa: course dari rombongannya sudah tersedia sejak login (tanpa kode apa pun); hanya yang aktif dapat dikerjakan.
            BuiltInRole::Student => ['dashboard.view', 'learner.view', 'learning.view', 'submission.view', 'submission.create', 'attempt.view', 'attempt.take', 'mygrade.view', 'myprogress.view'],
            default => ['dashboard.view'],
        };

        return array_values(array_intersect($all, $defaults));
    }
}
