<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

class AuditLogAccessTest extends TestCase
{
    use RefreshesMongoDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->refreshMongoDatabase();
    }

    public function test_superadmin_can_view_and_filter_audit_logs(): void
    {
        $pmo = User::create([
            'name' => 'Líder PMO',
            'email' => 'pmo@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Superadmin,
            'is_active' => true,
        ]);

        AuditLog::create([
            'actor_id' => (string) $pmo->getKey(),
            'actor_name' => 'Líder PMO',
            'actor_email' => 'pmo@utpl.edu.ec',
            'action' => 'user.created',
            'entity_type' => 'user',
            'entity_id' => 'u-2',
            'old_values' => null,
            'new_values' => ['role' => 'administrador'],
            'created_at' => now('UTC'),
        ]);

        AuditLog::create([
            'actor_id' => (string) $pmo->getKey(),
            'actor_name' => 'Líder PMO',
            'actor_email' => 'pmo@utpl.edu.ec',
            'action' => 'auth.login.success',
            'entity_type' => 'auth',
            'entity_id' => 'hidden-log-999',
            'created_at' => now('UTC'),
        ]);

        $this->actingAs($pmo)
            ->get('/auditoria?action=user.created')
            ->assertStatus(200)
            ->assertSee('Bitácora de auditoría')
            ->assertSee('u-2')
            ->assertDontSee('hidden-log-999');
    }

    public function test_manager_receives_403_on_audit_logs_route(): void
    {
        $manager = User::create([
            'name' => 'Gerente',
            'email' => 'gerente@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Administrador,
            'is_active' => true,
        ]);

        $this->actingAs($manager)
            ->get('/auditoria')
            ->assertForbidden();
    }
}
