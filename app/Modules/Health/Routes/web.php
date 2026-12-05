<?php

declare(strict_types=1);

use App\Modules\Health\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;

/*
 * Health module — terbuka tanpa login untuk pemantau uptime; hanya mengembalikan lulus/gagal per pemeriksaan.
 * Dibatasi laju agar tidak menjadi jalan membebani database.
 */

Route::middleware('throttle:30,1')->get('/health', HealthController::class)->name('health');
