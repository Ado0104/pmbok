<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\PasswordResetToken;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class AuthService
{
    public function __construct(
        private readonly AuditService $audit,
    ) {}

    /**
     * @return array{success: bool, error?: string, user?: User}
     */
    public function attemptLogin(string $email, string $password, bool $remember, Request $request): array
    {
        $normalizedEmail = mb_strtolower(trim($email));

        /** @var User|null $user */
        $user = User::query()->where('email', $normalizedEmail)->first();

        if ($user === null || ! Hash::check($password, $user->password)) {
            $this->audit->record(
                action: 'auth.login.failed',
                entityType: 'auth',
                entityId: $user !== null ? (string) $user->getKey() : null,
                actor: null,
                oldValues: null,
                newValues: ['reason' => 'invalid_credentials'],
                request: $request,
                actorEmailFallback: $normalizedEmail,
            );

            return [
                'success' => false,
                'error' => 'Las credenciales ingresadas no son válidas.',
            ];
        }

        if (! $user->is_active) {
            $this->audit->record(
                action: 'auth.login.failed',
                entityType: 'auth',
                entityId: (string) $user->getKey(),
                actor: $user,
                oldValues: null,
                newValues: ['reason' => 'inactive_user'],
                request: $request,
            );

            return [
                'success' => false,
                'error' => 'Tu cuenta se encuentra desactivada. Contacta al líder de la PMO.',
            ];
        }

        Auth::login($user, $remember);
        $user->forceFill(['last_login_at' => now('UTC')])->save();

        $this->audit->record(
            action: 'auth.login.success',
            entityType: 'auth',
            entityId: (string) $user->getKey(),
            actor: $user,
            oldValues: null,
            newValues: ['role' => $user->role->value],
            request: $request,
        );

        return [
            'success' => true,
            'user' => $user,
        ];
    }

    public function logout(Request $request): void
    {
        $user = Auth::user();

        if ($user instanceof User) {
            $this->audit->record(
                action: 'auth.logout',
                entityType: 'auth',
                entityId: (string) $user->getKey(),
                actor: $user,
                request: $request,
            );
        }

        Auth::logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }
    }

    public function createPasswordResetToken(string $email): ?string
    {
        $normalizedEmail = mb_strtolower(trim($email));

        /** @var User|null $user */
        $user = User::query()->where('email', $normalizedEmail)->first();

        if ($user === null || ! $user->is_active) {
            return null;
        }

        PasswordResetToken::query()->where('email', $normalizedEmail)->delete();

        $plainToken = Str::random(64);

        PasswordResetToken::create([
            'email' => $normalizedEmail,
            'token' => Hash::make($plainToken),
            'created_at' => now('UTC'),
        ]);

        $resetUrl = route('password.reset', [
            'token' => $plainToken,
            'email' => $normalizedEmail,
        ]);

        Mail::raw(
            "Hola {$user->name},\n\nSolicitaste restablecer tu contraseña en el Gestor de Proyectos PMBOK.\nAbre este enlace (válido por 60 minutos): {$resetUrl}\n",
            static function ($message) use ($normalizedEmail): void {
                $message->to($normalizedEmail)
                    ->subject('Recuperación de contraseña · Gestor de Proyectos PMBOK');
            },
        );

        return $plainToken;
    }

    /**
     * @return array{success: bool, error?: string}
     */
    public function resetPassword(string $email, string $token, string $newPassword, Request $request): array
    {
        $normalizedEmail = mb_strtolower(trim($email));

        /** @var PasswordResetToken|null $record */
        $record = PasswordResetToken::query()
            ->where('email', $normalizedEmail)
            ->orderByDesc('created_at')
            ->first();

        if ($record === null || $record->created_at->lt(now('UTC')->subMinutes(60)) || ! Hash::check($token, $record->token)) {
            return [
                'success' => false,
                'error' => 'El enlace de recuperación es inválido o ha expirado.',
            ];
        }

        /** @var User|null $user */
        $user = User::query()->where('email', $normalizedEmail)->first();

        if ($user === null || ! $user->is_active) {
            return [
                'success' => false,
                'error' => 'No es posible restablecer la contraseña para esta cuenta.',
            ];
        }

        $user->forceFill(['password' => $newPassword])->save();
        PasswordResetToken::query()->where('email', $normalizedEmail)->delete();

        $this->audit->record(
            action: 'auth.password.reset',
            entityType: 'auth',
            entityId: (string) $user->getKey(),
            actor: $user,
            oldValues: null,
            newValues: ['password_updated' => true],
            request: $request,
        );

        return ['success' => true];
    }
}
