<?php

declare(strict_types=1);

namespace App\Modules\Assignment\Http\Controllers;

use App\Core\Crud\CrudController;
use App\Core\Crud\CrudService;
use App\Modules\Assignment\Enums\LatePolicy;
use App\Modules\Assignment\Http\Requests\SaveAssignmentRequest;
use App\Modules\Assignment\Models\Assignment;
use App\Modules\Assignment\Services\AssignmentService;
use App\Modules\ClassRoom\Services\ClassRoomService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class AssignmentController extends CrudController
{
    public function __construct(
        private readonly AssignmentService $service,
        private readonly ClassRoomService $classes,
    ) {}

    /** @return CrudService<Assignment> */
    protected function service(): CrudService
    {
        return $this->service;
    }

    protected function page(): string
    {
        return 'Assignment/Assignment';
    }

    protected function routeName(): string
    {
        return 'admin.assignments';
    }

    protected function noun(): string
    {
        return 'Assignment';
    }

    protected function filterKeys(): array
    {
        return ['class_id', 'is_published'];
    }

    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'sort', 'direction', 'per_page', ...$this->filterKeys()]);

        return Inertia::render("{$this->page()}/Index", [
            'items' => $this->service->paginateFor($request->user(), $filters),
            'filters' => $filters,
            ...$this->options($request),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render("{$this->page()}/Create", $this->options(request()));
    }

    public function edit(Request $request, int $id): Response
    {
        return Inertia::render("{$this->page()}/Edit", ['item' => $this->service->show($id, $request->user()), ...$this->options($request)]);
    }

    public function store(SaveAssignmentRequest $request): RedirectResponse
    {
        return $this->stored($request, $request->validated());
    }

    public function update(SaveAssignmentRequest $request, int $id): RedirectResponse
    {
        return $this->updated($request, $id, $request->validated());
    }

    /** @return array<string, mixed> */
    private function options(Request $request): array
    {
        return ['classes' => $this->classes->manageableOptions($request->user()), 'modules' => $this->classes->manageableModuleOptions($request->user()), 'policies' => LatePolicy::options()];
    }
}
