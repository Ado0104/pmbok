<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshesMongoDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->refreshMongoDatabase();
    }

    public function test_superadmin_can_list_create_update_and_deactivate_users(): void
    {
        $pmo = User::create([
            'name' => 'Líder PMO',
            'email' => 'pmo@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Superadmin,
            'is_active' => true,
        ]);

        $this->actingAs($pmo)
            ->get('/admin/usuarios')
            ->assertStatus(200)
            ->assertSee('Gestión de usuarios');

        $this->actingAs($pmo)
            ->get('/admin/usuarios/crear')
            ->assertStatus(200)
            ->assertSee('Nuevo usuario');

        $createResponse = $this->actingAs($pmo)->post('/admin/usuarios', [
            'name' => 'Carlos Gerente',
            'email' => 'carlos@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'password_confirmation' => 'ClaveSegura123!',
            'role' => UserRole::Administrador->value,
        ]);

        $createResponse->assertRedirect('/admin/usuarios');

        $created = User::query()->where('email', 'carlos@utpl.edu.ec')->first();
        $this->assertNotNull($created);

        $this->actingAs($pmo)
            ->get("/admin/usuarios/{$created->getKey()}/editar")
            ->assertStatus(200)
            ->assertSee('Carlos Gerente');

        $this->actingAs($pmo)->put("/admin/usuarios/{$created->getKey()}", [
            'name' => 'Carlos Gerente Actualizado',
            'email' => 'carlos@utpl.edu.ec',
            'role' => UserRole::Superadmin->value,
            'password' => '',
            'password_confirmation' => '',
        ])->assertRedirect('/admin/usuarios');

        $created->refresh();
        $this->assertSame('Carlos Gerente Actualizado', $created->name);
        $this->assertTrue($created->isSuperadmin());

        $this->actingAs($pmo)
            ->patch("/admin/usuarios/{$created->getKey()}/estado")
            ->assertRedirect('/admin/usuarios');

        $created->refresh();
        $this->assertFalse($created->is_active);
        $this->assertTrue(AuditLog::query()->where('action', 'user.status_changed')->exists());
    }

    public function test_manager_cannot_access_user_management_endpoints(): void
    {
        $manager = User::create([
            'name' => 'Gerente',
            'email' => 'gerente@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Administrador,
            'is_active' => true,
        ]);

        $this->actingAs($manager)->get('/admin/usuarios')->assertForbidden();
        $this->actingAs($manager)->get('/admin/usuarios/crear')->assertForbidden();
        $this->actingAs($manager)->post('/admin/usuarios', [
            'name' => 'Intruso',
            'email' => 'intruso@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'password_confirmation' => 'ClaveSegura123!',
            'role' => UserRole::Superadmin->value,
        ])->assertForbidden();
    }
}
