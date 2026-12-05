<?php

declare(strict_types=1);

namespace App\Modules\ClassRoom\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\ClassRoom\Services\InstructorOptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class InstructorOptionController extends Controller
{
    public function __construct(
        private readonly InstructorOptionService $options,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        return response()->json($this->options->search(trim($request->string('q')->value())));
    }
}
