<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Role\Enums\BuiltInRole;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Akun contoh satu per role untuk pengembangan. Idempoten dan tidak menghapus apa pun.
 * Hanya berjalan di lingkungan local/staging; password dari config('seeding.demo_password').
 */
class DemoUserSeeder extends Seeder
{
    /** @var array<string, array{name: string, email: string, role?: string}> `role` bila kunci bukan nama role (mis. beberapa akun dengan role sama) */
    public const ACCOUNTS = [
        'admin_central' => ['name' => 'Demo Admin Pusat', 'email' => 'admincentral@example.com'],
        'admin_branch' => ['name' => 'Demo Admin Cabang', 'email' => 'adminbranch@example.com'],
        'instructor' => ['name' => 'Demo Instructor', 'email' => 'instructor@example.com'],
        'instructor_ubud' => ['name' => 'Demo Instructor Ubud', 'email' => 'instructor.ubud@example.com', 'role' => 'instructor'],
        'student' => ['name' => 'Demo Student', 'email' => 'student@example.com'],
    ];

    public function run(): void
    {
        if (! app()->environment(['local', 'staging', 'testing'])) {
            return;
        }

        DB::transaction(function (): void {
            foreach (self::ACCOUNTS as $role => $account) {
                $user = User::updateOrCreate(
                    ['email' => $account['email']],
                    ['name' => $account['name'], 'password' => config('seeding.demo_password')],
                );

                $user->syncRoles([BuiltInRole::from($account['role'] ?? $role)->value]);
            }
        });
    }
}
