<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshesMongoDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->refreshMongoDatabase();
    }

    public function test_forgot_password_page_and_request_work_for_registered_and_unknown_emails(): void
    {
        User::create([
            'name' => 'Gerente Uno',
            'email' => 'gerente@utpl.edu.ec',
            'password' => 'ClaveInicial123!',
            'role' => UserRole::Administrador,
            'is_active' => true,
        ]);

        $this->get('/recuperar-contrasena')->assertStatus(200)->assertSee('Recuperar contraseña');

        $this->post('/recuperar-contrasena', ['email' => 'gerente@utpl.edu.ec'])
            ->assertRedirect('/recuperar-contrasena')
            ->assertSessionHas('status');

        $this->post('/recuperar-contrasena', ['email' => 'desconocido@utpl.edu.ec'])
            ->assertRedirect('/recuperar-contrasena')
            ->assertSessionHas('status');
    }

    public function test_user_can_reset_password_via_http_flow(): void
    {
        $user = User::create([
            'name' => 'Gerente Uno',
            'email' => 'gerente@utpl.edu.ec',
            'password' => 'ClaveInicial123!',
            'role' => UserRole::Administrador,
            'is_active' => true,
        ]);

        $token = app(AuthService::class)->createPasswordResetToken('gerente@utpl.edu.ec');
        $this->assertNotNull($token);

        $this->get("/restablecer-contrasena/{$token}?email=gerente@utpl.edu.ec")
            ->assertStatus(200)
            ->assertSee('Restablecer contraseña');

        $response = $this->post('/restablecer-contrasena', [
            'token' => $token,
            'email' => 'gerente@utpl.edu.ec',
            'password' => 'NuevaClaveSegura789!',
            'password_confirmation' => 'NuevaClaveSegura789!',
        ]);

        $response->assertRedirect('/login')
            ->assertSessionHas('status');

        $user->refresh();
        $this->assertTrue(Hash::check('NuevaClaveSegura789!', $user->password));
    }
}
