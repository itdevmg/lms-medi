<?php

declare(strict_types=1);

namespace App\Modules\Health\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Health\Services\HealthCheckService;
use Illuminate\Http\JsonResponse;

/** Endpoint untuk pemantau uptime: 200 bila semua lulus, 503 bila ada yang gagal. */
final class HealthController extends Controller
{
    public function __invoke(HealthCheckService $health): JsonResponse
    {
        $checks = $health->run();
        $ok = ! in_array(false, $checks, true);

        return response()->json(['status' => $ok ? 'ok' : 'degraded', 'checks' => $checks], $ok ? 200 : 503);
    }
}
