<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\PasswordResetToken;
use App\Models\User;
use App\Services\AuditService;
use App\Services\AuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

class AuthServiceTest extends TestCase
{
    use RefreshesMongoDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->refreshMongoDatabase();
    }

    public function test_attempt_login_succeeds_for_active_user_and_audits_event(): void
    {
        $user = User::create([
            'name' => 'Gerente Activo',
            'email' => 'gerente@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Administrador,
            'is_active' => true,
        ]);

        $service = new AuthService(new AuditService);
        $request = Request::create('/login', 'POST');

        $result = $service->attemptLogin('GERENTE@utpl.edu.ec', 'ClaveSegura123!', false, $request);

        $this->assertTrue($result['success']);
        $this->assertSame((string) $user->getKey(), (string) auth()->id());
        $this->assertDatabaseHasAudit('auth.login.success', 'gerente@utpl.edu.ec');
    }

    public function test_attempt_login_rejects_inactive_user_and_audits_failure(): void
    {
        User::create([
            'name' => 'Gerente Inactivo',
            'email' => 'inactivo@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Administrador,
            'is_active' => false,
        ]);

        $service = new AuthService(new AuditService);
        $result = $service->attemptLogin('inactivo@utpl.edu.ec', 'ClaveSegura123!', false, Request::create('/login', 'POST'));

        $this->assertFalse($result['success']);
        $this->assertNull(auth()->id());
        $this->assertDatabaseHasAudit('auth.login.failed', 'inactivo@utpl.edu.ec');
    }

    public function test_password_reset_validates_expiration_and_updates_hash(): void
    {
        $user = User::create([
            'name' => 'PMO',
            'email' => 'pmo@utpl.edu.ec',
            'password' => 'ClaveInicial123!',
            'role' => UserRole::Superadmin,
            'is_active' => true,
        ]);

        $service = new AuthService(new AuditService);
        $plainToken = $service->createPasswordResetToken('pmo@utpl.edu.ec');

        $this->assertNotNull($plainToken);

        $resetResult = $service->resetPassword(
            'pmo@utpl.edu.ec',
            $plainToken,
            'NuevaClaveSegura456!',
            Request::create('/restablecer-contrasena', 'POST'),
        );

        $this->assertTrue($resetResult['success']);

        $user->refresh();
        $this->assertTrue(Hash::check('NuevaClaveSegura456!', $user->password));
        $this->assertSame(0, PasswordResetToken::query()->where('email', 'pmo@utpl.edu.ec')->count());
        $this->assertDatabaseHasAudit('auth.password.reset', 'pmo@utpl.edu.ec');
    }

    public function test_expired_password_reset_token_is_rejected(): void
    {
        User::create([
            'name' => 'PMO',
            'email' => 'pmo@utpl.edu.ec',
            'password' => 'ClaveInicial123!',
            'role' => UserRole::Superadmin,
            'is_active' => true,
        ]);

        PasswordResetToken::create([
            'email' => 'pmo@utpl.edu.ec',
            'token' => Hash::make('token-expirado'),
            'created_at' => now('UTC')->subMinutes(61),
        ]);

        $service = new AuthService(new AuditService);
        $result = $service->resetPassword(
            'pmo@utpl.edu.ec',
            'token-expirado',
            'NuevaClaveSegura456!',
            Request::create('/restablecer-contrasena', 'POST'),
        );

        $this->assertFalse($result['success']);
    }

    private function assertDatabaseHasAudit(string $action, string $email): void
    {
        $exists = AuditLog::query()
            ->where('action', $action)
            ->where('actor_email', $email)
            ->exists();

        $this->assertTrue($exists, "Se esperaba registro de auditoría '{$action}' para '{$email}'.");
    }
}
