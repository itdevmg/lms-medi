<?php

declare(strict_types=1);

namespace App\Modules\Teaching\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\ClassRoom\Services\ClassRoomService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

final class TeachingController extends Controller
{
    public function __construct(
        private readonly ClassRoomService $classes,
    ) {}

    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'sort', 'direction', 'per_page']);

        return Inertia::render('Teaching/Index', [
            'items' => $this->classes->paginateAssigned($request->user(), $filters),
            'filters' => $filters,
        ]);
    }

    public function show(int $id): Response
    {
        $class = $this->classes->find($id);
        Gate::authorize('view', $class);

        return Inertia::render('Teaching/Show', ['item' => $this->classes->describe($class)]);
    }
}
