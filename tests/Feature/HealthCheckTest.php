<?php

declare(strict_types=1);

use App\Modules\Health\Services\HealthCheckService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Carbon::setTestNow('2026-10-29 09:00:00');
    Storage::fake('local');
});

it('reports degraded until the scheduler heartbeat exists, then ok', function (): void {
    $this->getJson('/health')->assertStatus(503)->assertJsonPath('status', 'degraded')->assertJsonPath('checks.scheduler', false)
        ->assertJsonPath('checks.database', true)->assertJsonPath('checks.storage', true);

    Cache::put(HealthCheckService::HEARTBEAT_KEY, now()->timestamp, 900);
    $this->getJson('/health')->assertOk()->assertJsonPath('status', 'ok');

    Carbon::setTestNow(now()->addSeconds(HealthCheckService::SCHEDULER_STALE_SECONDS + 1)); // detak berhenti
    $this->getJson('/health')->assertStatus(503)->assertJsonPath('checks.scheduler', false);
});

it('flags a database queue that has jobs waiting too long', function (): void {
    config(['queue.default' => 'database']);
    Cache::put(HealthCheckService::HEARTBEAT_KEY, now()->timestamp, 900);
    $this->getJson('/health')->assertOk();

    DB::table('jobs')->insert(['queue' => 'default', 'payload' => '{}', 'attempts' => 0, 'available_at' => now()->subSeconds(HealthCheckService::QUEUE_STUCK_SECONDS + 60)->timestamp, 'created_at' => now()->timestamp]);

    $this->getJson('/health')->assertStatus(503)->assertJsonPath('checks.queue', false);
});

it('requires a fresh backup in production only', function (): void {
    Cache::put(HealthCheckService::HEARTBEAT_KEY, now()->timestamp, 900);
    $this->getJson('/health')->assertOk()->assertJsonMissingPath('checks.backup'); // lokal/testing: tidak diwajibkan

    $this->app->detectEnvironment(fn (): string => 'production');
    $this->getJson('/health')->assertStatus(503)->assertJsonPath('checks.backup', false);

    Storage::disk('local')->put('backups/lms-20261029-020000.sql.gz', 'x');
    $this->getJson('/health')->assertOk()->assertJsonPath('checks.backup', true);

    touch(Storage::disk('local')->path('backups/lms-20261029-020000.sql.gz'), now()->subHours(HealthCheckService::BACKUP_MAX_AGE_HOURS + 1)->timestamp);
    $this->getJson('/health')->assertStatus(503)->assertJsonPath('checks.backup', false);
});

it('has only boolean results so nothing sensitive can leak', function (): void {
    $checks = $this->getJson('/health')->json('checks');

    expect($checks)->each->toBeBool()->and(json_encode($checks))->not->toContain(base_path());
});
