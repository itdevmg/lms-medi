<?php

declare(strict_types=1);

namespace App\Modules\Quiz\Http\Controllers;

use App\Core\Crud\CrudController;
use App\Core\Crud\CrudService;
use App\Modules\ClassRoom\Services\ClassRoomService;
use App\Modules\Quiz\Http\Requests\SaveQuizRequest;
use App\Modules\Quiz\Models\Quiz;
use App\Modules\Quiz\Services\QuizService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class QuizController extends CrudController
{
    public function __construct(
        private readonly QuizService $service,
        private readonly ClassRoomService $classes,
    ) {}

    /** @return CrudService<Quiz> */
    protected function service(): CrudService
    {
        return $this->service;
    }

    protected function page(): string
    {
        return 'Quiz/Quiz';
    }

    protected function routeName(): string
    {
        return 'admin.quizzes';
    }

    protected function noun(): string
    {
        return 'Quiz';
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
        return Inertia::render("{$this->page()}/Edit", [
            'item' => $this->service->show($id, $request->user()),
            ...$this->options($request),
        ]);
    }

    public function store(SaveQuizRequest $request): RedirectResponse
    {
        return $this->stored($request, $request->validated());
    }

    public function update(SaveQuizRequest $request, int $id): RedirectResponse
    {
        return $this->updated($request, $id, $request->validated());
    }

    /** @return array<string, mixed> */
    private function options(Request $request): array
    {
        return ['classes' => $this->classes->manageableOptions($request->user()), 'modules' => $this->classes->manageableModuleOptions($request->user())];
    }
}
