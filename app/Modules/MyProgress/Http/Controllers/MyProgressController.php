<?php

declare(strict_types=1);

namespace App\Modules\MyProgress\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Progress\Services\ProgressReport;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Progress dan riwayat belajar milik peserta sendiri. */
final class MyProgressController extends Controller
{
    public function __construct(
        private readonly ProgressReport $report,
    ) {}

    public function __invoke(Request $request): Response
    {
        return Inertia::render('MyProgress/Index', $this->report->forStudent($request->user()));
    }
}
