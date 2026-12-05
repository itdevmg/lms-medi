<?php

declare(strict_types=1);

use App\Models\User;
use Database\Seeders\DemoUserSeeder;
use Database\Seeders\RolePermissionSeeder;

it('seeds one demo account per role and is idempotent', function (): void {
    $this->seed(RolePermissionSeeder::class);

    $this->seed(DemoUserSeeder::class);
    $this->seed(DemoUserSeeder::class);

    expect(User::whereIn('email', array_column(DemoUserSeeder::ACCOUNTS, 'email'))->count())->toBe(count(DemoUserSeeder::ACCOUNTS));
    foreach (DemoUserSeeder::ACCOUNTS as $role => $account) {
        expect(User::where('email', $account['email'])->firstOrFail()->hasRole($account['role'] ?? $role))->toBeTrue();
    }
});
