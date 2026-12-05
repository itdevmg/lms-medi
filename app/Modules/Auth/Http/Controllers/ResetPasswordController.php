<?php

declare(strict_types=1);

namespace App\Modules\Auth\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Auth\Http\Requests\ResetPasswordRequest;
use App\Modules\Auth\Services\PasswordResetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class ResetPasswordController extends Controller
{
    public function __construct(
        private readonly PasswordResetService $resets,
    ) {}

    public function create(Request $request, string $token): Response
    {
        return Inertia::render('Auth/ResetPassword', [
            'token' => $token,
            'email' => $request->string('email')->value(),
        ]);
    }

    public function store(ResetPasswordRequest $request): RedirectResponse
    {
        $this->resets->reset([
            'email' => $request->string('email')->value(),
            'token' => $request->string('token')->value(),
            'password' => $request->string('password')->value(),
        ]);

        return to_route('login')->with('status', 'Password berhasil direset. Silakan masuk dengan password baru.');
    }
}
