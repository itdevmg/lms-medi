<?php

declare(strict_types=1);

namespace App\Modules\Auth\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Auth\Http\Requests\ForgotPasswordRequest;
use App\Modules\Auth\Services\PasswordResetService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

final class ForgotPasswordController extends Controller
{
    public function __construct(
        private readonly PasswordResetService $resets,
    ) {}

    public function create(): Response
    {
        return Inertia::render('Auth/ForgotPassword', ['status' => session('status')]);
    }

    public function store(ForgotPasswordRequest $request): RedirectResponse
    {
        $this->resets->sendResetLink($request->string('email')->value());

        return back()->with('status', 'Jika email terdaftar dan akunnya aktif, tautan reset password telah dikirim.');
    }
}
