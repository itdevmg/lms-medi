<?php

declare(strict_types=1);

namespace App\Modules\Organization\Http\Controllers;

use App\Core\Crud\CrudController;
use App\Core\Crud\CrudService;
use App\Modules\Organization\Http\Requests\SaveInstructorProfileRequest;
use App\Modules\Organization\Models\InstructorProfile;
use App\Modules\Organization\Services\InstructorProfileService;
use App\Modules\Organization\Services\OrganizationService;
use Illuminate\Http\RedirectResponse;

final class InstructorProfileController extends CrudController
{
    public function __construct(
        private readonly InstructorProfileService $service,
        private readonly OrganizationService $organizations,
    ) {}

    /** @return CrudService<InstructorProfile> */
    protected function service(): CrudService
    {
        return $this->service;
    }

    protected function page(): string
    {
        return 'Organization/InstructorProfile';
    }

    protected function routeName(): string
    {
        return 'admin.organization.instructor-profiles';
    }

    protected function noun(): string
    {
        return 'Profil dosen';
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

    public function store(SaveInstructorProfileRequest $request): RedirectResponse
    {
        return $this->stored($request, $request->validated());
    }

    public function update(SaveInstructorProfileRequest $request, int $id): RedirectResponse
    {
        return $this->updated($request, $id, $request->validated());
    }
}
