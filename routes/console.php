<?php

use App\Modules\Health\Services\HealthCheckService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Detak scheduler tiap menit: /health melaporkan gagal bila detak berhenti (cron/scheduler mati = cadangan tidak jalan).
Schedule::call(fn () => Cache::put(HealthCheckService::HEARTBEAT_KEY, now()->timestamp, 900))->everyMinute()->name('scheduler-heartbeat');

// Attempt quiz yang ditinggalkan peserta ditutup dan dinilai otomatis (tanpa ini tidak pernah masuk nilai/progress).
Schedule::command('attempts:close-expired')->everyMinute()->onOneServer()->withoutOverlapping();

// Cadangan database harian pukul 02:00 (disimpan 14 hari). Butuh scheduler berjalan: php artisan schedule:work / cron.
Schedule::command('db:backup --report-after=14')->dailyAt('02:00')->onOneServer()->withoutOverlapping();
