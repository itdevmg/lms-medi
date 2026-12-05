<?php

declare(strict_types=1);

namespace App\Modules\Question\Http\Controllers;

use App\Core\Crud\CrudController;
use App\Core\Crud\CrudService;
use App\Modules\ClassRoom\Services\ClassRoomService;
use App\Modules\Question\Enums\QuestionType;
use App\Modules\Question\Http\Requests\SaveQuestionRequest;
use App\Modules\Question\Models\Question;
use App\Modules\Question\Services\QuestionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class QuestionController extends CrudController
{
    public function __construct(
        private readonly QuestionService $service,
        private readonly ClassRoomService $classes,
    ) {}

    /** @return CrudService<Question> */
    protected function service(): CrudService
    {
        return $this->service;
    }

    protected function page(): string
    {
        return 'Question/Question';
    }

    protected function routeName(): string
    {
        return 'admin.questions';
    }

    protected function noun(): string
    {
        return 'Soal';
    }

    protected function filterKeys(): array
    {
        return ['course_id', 'type'];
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

    public function store(SaveQuestionRequest $request): RedirectResponse
    {
        return $this->stored($request, $request->validated());
    }

    public function update(SaveQuestionRequest $request, int $id): RedirectResponse
    {
        return $this->updated($request, $id, $request->validated());
    }

    /** @return array<string, mixed> */
    private function options(Request $request): array
    {
        return ['courses' => $this->classes->manageableCourseOptions($request->user()), 'types' => QuestionType::options()];
    }
}
