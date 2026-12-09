<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Services\AuthService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PasswordResetController extends Controller
{
    public function __construct(
        private readonly AuthService $authService,
    ) {}

    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(ForgotPasswordRequest $request): RedirectResponse
    {
        $this->authService->createPasswordResetToken((string) $request->validated('email'));

        return redirect()
            ->route('password.request')
            ->with('status', 'Si el correo pertenece a una cuenta activa, recibirás un enlace para restablecer tu contraseña.');
    }

    public function edit(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function update(ResetPasswordRequest $request): RedirectResponse
    {
        $result = $this->authService->resetPassword(
            email: (string) $request->validated('email'),
            token: (string) $request->validated('token'),
            newPassword: (string) $request->validated('password'),
            request: $request,
        );

        if (! $result['success']) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => $result['error'] ?? 'No fue posible restablecer la contraseña.']);
        }

        return redirect()
            ->route('login')
            ->with('status', 'Tu contraseña ha sido restablecida. Ya puedes iniciar sesión.');
    }
}
