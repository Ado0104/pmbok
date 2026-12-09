<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\User;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

class UserModelTest extends TestCase
{
    use RefreshesMongoDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->refreshMongoDatabase();
    }

    public function test_user_normalizes_email_hashes_password_and_exposes_role_helpers(): void
    {
        $superadmin = User::create([
            'name' => 'Líder PMO',
            'email' => '  PMO@Utpl.Edu.Ec ',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Superadmin,
            'is_active' => true,
        ]);

        $manager = User::create([
            'name' => 'Gerente Uno',
            'email' => 'gerente1@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Administrador,
            'is_active' => true,
        ]);

        $this->assertSame('pmo@utpl.edu.ec', $superadmin->email);
        $this->assertNotSame('ClaveSegura123!', $superadmin->password);
        $this->assertTrue($superadmin->isSuperadmin());
        $this->assertFalse($superadmin->isManager());
        $this->assertTrue($manager->isManager());
        $this->assertFalse($manager->isSuperadmin());
        $this->assertSame('Superadmin (Líder PMO)', UserRole::Superadmin->label());
        $this->assertSame(['superadmin', 'administrador'], UserRole::values());
    }

    public function test_project_for_user_scope_isolates_managers_and_allows_superadmin(): void
    {
        $superadmin = User::create([
            'name' => 'PMO',
            'email' => 'pmo@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Superadmin,
            'is_active' => true,
        ]);

        $managerA = User::create([
            'name' => 'Gerente A',
            'email' => 'a@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Administrador,
            'is_active' => true,
        ]);

        $managerB = User::create([
            'name' => 'Gerente B',
            'email' => 'b@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Administrador,
            'is_active' => true,
        ]);

        Project::create([
            'code' => 'PRJ-001',
            'name' => 'Proyecto Alfa',
            'manager_id' => (string) $managerA->getKey(),
            'status' => 'activo',
            'current_phase' => 'inicio',
        ]);

        Project::create([
            'code' => 'PRJ-002',
            'name' => 'Proyecto Beta',
            'manager_id' => (string) $managerB->getKey(),
            'status' => 'activo',
            'current_phase' => 'inicio',
        ]);

        $this->assertCount(2, Project::query()->forUser($superadmin)->get());
        $this->assertCount(1, Project::query()->forUser($managerA)->get());
        $this->assertSame('PRJ-001', Project::query()->forUser($managerA)->first()?->code);
        $this->assertCount(1, Project::query()->forUser($managerB)->get());
        $this->assertSame('PRJ-002', Project::query()->forUser($managerB)->first()?->code);
    }

    public function test_audit_log_persists_immutable_event_in_mongodb(): void
    {
        $log = AuditLog::create([
            'actor_id' => 'usr-1',
            'actor_name' => 'PMO',
            'actor_email' => 'pmo@utpl.edu.ec',
            'action' => 'user.created',
            'entity_type' => 'user',
            'entity_id' => 'usr-2',
            'old_values' => null,
            'new_values' => ['role' => 'administrador'],
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'created_at' => now('UTC'),
        ]);

        $found = AuditLog::query()->find($log->getKey());
        $this->assertNotNull($found);
        $this->assertSame('user.created', $found->action);
        $this->assertSame(['role' => 'administrador'], $found->new_values);
    }
}
