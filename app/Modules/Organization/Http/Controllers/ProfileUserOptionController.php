<?php

declare(strict_types=1);

namespace App\Modules\Organization\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Organization\Services\ProfileUserOptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class ProfileUserOptionController extends Controller
{
    public function __construct(
        private readonly ProfileUserOptionService $options,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $kind = $request->validate(['kind' => ['required', 'in:student,instructor,user']])['kind'];

        return response()->json($this->options->search($kind, trim($request->string('q')->value())));
    }
}
