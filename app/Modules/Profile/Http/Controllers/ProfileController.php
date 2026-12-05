<?php

declare(strict_types=1);

namespace App\Modules\Profile\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Profile\Http\Requests\UpdateProfileRequest;
use App\Modules\Profile\Services\ProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class ProfileController extends Controller
{
    public function __construct(
        private readonly ProfileService $profile,
    ) {}

    public function edit(Request $request): Response
    {
        return Inertia::render('Profile/Edit', [
            'profile' => $this->profile->show($request->user()),
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $this->profile->updateName($request->user(), $request->string('name')->trim()->value());

        return back()->with('success', 'Profil berhasil diperbarui.');
    }
}
