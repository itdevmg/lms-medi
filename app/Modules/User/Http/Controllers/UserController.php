<?php

declare(strict_types=1);

namespace App\Modules\User\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\User\Http\Requests\StoreUserRequest;
use App\Modules\User\Http\Requests\UpdateUserRequest;
use App\Modules\User\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

final class UserController extends Controller
{
    public function __construct(
        private readonly UserService $users,
    ) {}

    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'role', 'sort', 'direction', 'per_page']);

        return Inertia::render('User/Index', [
            'users' => $this->users->paginate($request->user(), $filters),
            'filters' => $filters,
            'roles' => $this->users->roleOptions($request->user()),
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('User/Create', [
            'roles' => $this->users->roleOptions($request->user()),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $this->users->create($request->user(), $request->safe()->all());

        return to_route('admin.users.index')->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function edit(Request $request, User $user): Response
    {
        Gate::authorize('update', $user);

        return Inertia::render('User/Edit', [
            'user' => $this->users->show($user, $request->user()),
            'roles' => $this->users->roleOptions($request->user()),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->users->update($request->user(), $user, $request->safe()->all());

        return to_route('admin.users.index')->with('success', 'Pengguna berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('delete', $user);

        $this->users->delete($request->user(), $user);

        return to_route('admin.users.index')->with('delete', 'Pengguna berhasil dihapus.');
    }
}
