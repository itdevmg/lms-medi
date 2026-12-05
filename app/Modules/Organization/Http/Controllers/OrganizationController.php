<?php

declare(strict_types=1);

namespace App\Modules\Organization\Http\Controllers;

use App\Core\Crud\CrudController;
use App\Core\Crud\CrudService;
use App\Modules\Organization\Http\Requests\SaveOrganizationRequest;
use App\Modules\Organization\Models\Organization;
use App\Modules\Organization\Services\OrganizationService;
use Illuminate\Http\RedirectResponse;

final class OrganizationController extends CrudController
{
    public function __construct(
        private readonly OrganizationService $service,
    ) {}

    /** @return CrudService<Organization> */
    protected function service(): CrudService
    {
        return $this->service;
    }

    protected function page(): string
    {
        return 'Organization/Organization';
    }

    protected function routeName(): string
    {
        return 'admin.organization.organizations';
    }

    protected function noun(): string
    {
        return 'Organisasi';
    }

    public function store(SaveOrganizationRequest $request): RedirectResponse
    {
        return $this->stored($request, $request->validated());
    }

    public function update(SaveOrganizationRequest $request, int $id): RedirectResponse
    {
        return $this->updated($request, $id, $request->validated());
    }
}
