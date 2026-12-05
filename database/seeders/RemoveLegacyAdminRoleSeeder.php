<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Sekali jalan, atas izin tertulis pengguna: menghapus role lama `admin` (Super Admin adalah administrator).
 * Aman: hanya menghapus role `admin` yang TIDAK dipakai satu pun pengguna; bila masih dipakai, dilewati.
 * Tidak dipanggil dari DatabaseSeeder; jalankan manual per lingkungan.
 */
class RemoveLegacyAdminRoleSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $role = Role::query()->where('name', 'admin')->where('guard_name', 'web')->first();

            if ($role === null) {
                $this->command?->info('Role admin tidak ada; tidak ada yang dihapus.');

                return;
            }

            if ($role->users()->exists()) {
                $this->command?->warn('Role admin masih dipakai pengguna; dilewati. Pindahkan penggunanya lebih dulu.');

                return;
            }

            $role->delete(); // pivot role_has_permissions ikut terhapus oleh foreign key cascade
            $this->command?->info('Role admin dihapus.');
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
