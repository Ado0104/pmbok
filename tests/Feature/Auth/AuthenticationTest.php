<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshesMongoDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->refreshMongoDatabase();
    }

    public function test_login_page_renders_accessible_spanish_form(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200)
            ->assertSee('Iniciar sesión')
            ->assertSee('Correo electrónico')
            ->assertSee('Contraseña')
            ->assertSee('¿Olvidaste tu contraseña?');
    }

    public function test_active_user_can_login_and_logout_with_audit_trail(): void
    {
        $user = User::create([
            'name' => 'Gerente Uno',
            'email' => 'gerente@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Administrador,
            'is_active' => true,
        ]);

        $loginResponse = $this->post('/login', [
            'email' => 'gerente@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
        ]);

        $loginResponse->assertRedirect('/proyectos');
        $this->assertAuthenticatedAs($user);

        $logoutResponse = $this->post('/logout');
        $logoutResponse->assertRedirect('/login');
        $this->assertGuest();

        $this->assertTrue(AuditLog::query()->where('action', 'auth.login.success')->exists());
        $this->assertTrue(AuditLog::query()->where('action', 'auth.logout')->exists());
    }

    public function test_invalid_credentials_and_inactive_accounts_cannot_login(): void
    {
        User::create([
            'name' => 'Inactivo',
            'email' => 'inactivo@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Administrador,
            'is_active' => false,
        ]);

        $this->from('/login')
            ->post('/login', [
                'email' => 'inactivo@utpl.edu.ec',
                'password' => 'ClaveSegura123!',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();

        $this->from('/login')
            ->post('/login', [
                'email' => 'noexiste@utpl.edu.ec',
                'password' => 'Cualquiera123!',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}
