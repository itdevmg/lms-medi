<?php

declare(strict_types=1);

namespace App\Modules\Organization\Http\Controllers;

use App\Core\Crud\CrudController;
use App\Core\Crud\CrudService;
use App\Modules\Organization\Http\Requests\SaveUserScopeRequest;
use App\Modules\Organization\Models\UserScope;
use App\Modules\Organization\Services\BranchService;
use App\Modules\Organization\Services\OrganizationService;
use App\Modules\Organization\Services\UserScopeService;
use Illuminate\Http\RedirectResponse;

final class UserScopeController extends CrudController
{
    public function __construct(
        private readonly UserScopeService $service,
        private readonly OrganizationService $organizations,
        private readonly BranchService $branches,
    ) {}

    /** @return CrudService<UserScope> */
    protected function service(): CrudService
    {
        return $this->service;
    }

    protected function page(): string
    {
        return 'Organization/UserScope';
    }

    protected function routeName(): string
    {
        return 'admin.organization.user-scopes';
    }

    protected function noun(): string
    {
        return 'Cakupan pengguna';
    }

    protected function filterKeys(): array
    {
        return ['organization_id', 'branch_id'];
    }

    protected function formProps(): array
    {
        return [
            'organizations' => $this->organizations->options(),
            'branches' => $this->branches->options(),
        ];
    }

    public function store(SaveUserScopeRequest $request): RedirectResponse
    {
        return $this->stored($request, $request->validated());
    }

    public function update(SaveUserScopeRequest $request, int $id): RedirectResponse
    {
        return $this->updated($request, $id, $request->validated());
    }
}
