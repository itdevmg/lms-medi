<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Sekali jalan, atas izin tertulis pemilik (5 Des 2026): menghapus sisa onboarding staff — role `admin_unit` dan izin
 * `learner.join` (fitur kode join sudah dihapus, D93). Role hanya dihapus bila TIDAK dipakai pengguna mana pun.
 * Idempoten; tidak dipanggil dari DatabaseSeeder (jalankan manual per lingkungan).
 * Penerapan: php artisan db:seed --class=RemoveLegacyRoleAndPermissionSeeder
 */
class RemoveLegacyRoleAndPermissionSeeder extends Seeder
{
    private const ROLE = 'admin_unit';

    private const PERMISSION = 'learner.join';

    public function run(): void
    {
        DB::transaction(function (): void {
            $role = Role::query()->where('name', self::ROLE)->where('guard_name', 'web')->first();

            if ($role === null) {
                $this->command?->info('Role '.self::ROLE.' tidak ada; dilewati.');
            } elseif ($role->users()->exists()) {
                $this->command?->warn('Role '.self::ROLE.' masih dipakai pengguna; dilewati. Pindahkan penggunanya lebih dulu.');
            } else {
                $role->delete(); // pivot role_has_permissions ikut terhapus oleh foreign key cascade
                $this->command?->info('Role '.self::ROLE.' dihapus.');
            }

            $permission = Permission::query()->where('name', self::PERMISSION)->where('guard_name', 'web')->first();

            if ($permission === null) {
                $this->command?->info('Izin '.self::PERMISSION.' tidak ada; dilewati.');
            } else {
                $permission->delete(); // pivot role_has_permissions/model_has_permissions ikut terhapus oleh foreign key cascade
                $this->command?->info('Izin '.self::PERMISSION.' dihapus.');
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
