<?php

declare(strict_types=1);

namespace App\Modules\Role\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Role\Http\Requests\StoreRoleRequest;
use App\Modules\Role\Http\Requests\UpdateRoleRequest;
use App\Modules\Role\Services\RoleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

final class RoleController extends Controller
{
    public function __construct(
        private readonly RoleService $roles,
    ) {}

    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'sort', 'direction', 'per_page']);

        return Inertia::render('Role/Index', [
            'roles' => $this->roles->paginate($filters),
            'filters' => $filters,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Role/Create', [
            'catalog' => $this->roles->permissionCatalog(),
        ]);
    }

    public function store(StoreRoleRequest $request): RedirectResponse
    {
        $this->roles->create($request->string('name')->value(), $request->input('permissions', []));

        return to_route('admin.roles.index')->with('success', 'Role berhasil dibuat.');
    }

    public function edit(Role $role): Response
    {
        return Inertia::render('Role/Edit', [
            'role' => $this->roles->show($role),
            'catalog' => $this->roles->permissionCatalog(),
        ]);
    }

    public function update(UpdateRoleRequest $request, Role $role): RedirectResponse
    {
        $this->roles->update($role, $request->string('name', $role->name)->value(), $request->input('permissions', []));

        return to_route('admin.roles.index')->with('success', 'Role berhasil diperbarui.');
    }

    public function destroy(Role $role): RedirectResponse
    {
        $this->roles->delete($role);

        return to_route('admin.roles.index')->with('delete', 'Role berhasil dihapus.');
    }
}
