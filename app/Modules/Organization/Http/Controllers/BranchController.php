<?php

declare(strict_types=1);

namespace App\Modules\Organization\Http\Controllers;

use App\Core\Crud\CrudController;
use App\Core\Crud\CrudService;
use App\Modules\Organization\Http\Requests\SaveBranchRequest;
use App\Modules\Organization\Models\Branch;
use App\Modules\Organization\Services\BranchService;
use App\Modules\Organization\Services\OrganizationService;
use Illuminate\Http\RedirectResponse;

final class BranchController extends CrudController
{
    public function __construct(
        private readonly BranchService $service,
        private readonly OrganizationService $organizations,
    ) {}

    /** @return CrudService<Branch> */
    protected function service(): CrudService
    {
        return $this->service;
    }

    protected function page(): string
    {
        return 'Organization/Branch';
    }

    protected function routeName(): string
    {
        return 'admin.organization.branches';
    }

    protected function noun(): string
    {
        return 'Cabang';
    }

    protected function filterKeys(): array
    {
        return ['organization_id'];
    }

    protected function formProps(): array
    {
        return [
            'organizations' => $this->organizations->options(),
        ];
    }

    public function store(SaveBranchRequest $request): RedirectResponse
    {
        return $this->stored($request, $request->validated());
    }

    public function update(SaveBranchRequest $request, int $id): RedirectResponse
    {
        return $this->updated($request, $id, $request->validated());
    }
}
