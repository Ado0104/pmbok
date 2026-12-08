<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditService;
use App\Services\UserManagementService;
use DomainException;
use Illuminate\Http\Request;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

class UserManagementServiceTest extends TestCase
{
    use RefreshesMongoDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->refreshMongoDatabase();
    }

    public function test_create_update_role_and_toggle_active_generate_audit_logs(): void
    {
        $pmo = User::create([
            'name' => 'PMO Principal',
            'email' => 'pmo@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Superadmin,
            'is_active' => true,
        ]);

        $service = new UserManagementService(new AuditService);
        $request = Request::create('/admin/usuarios', 'POST');

        $created = $service->create([
            'name' => 'Ana Gerente',
            'email' => 'ana@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Administrador->value,
        ], $pmo, $request);

        $this->assertTrue($created->isManager());
        $this->assertTrue(AuditLog::query()->where('action', 'user.created')->where('entity_id', (string) $created->getKey())->exists());

        $updated = $service->update($created, [
            'name' => 'Ana Líder',
            'email' => 'ana@utpl.edu.ec',
            'role' => UserRole::Superadmin->value,
        ], $pmo, $request);

        $this->assertTrue($updated->isSuperadmin());
        $roleLog = AuditLog::query()->where('action', 'user.role_changed')->where('entity_id', (string) $created->getKey())->first();
        $this->assertNotNull($roleLog);
        $this->assertSame(['role' => 'administrador'], $roleLog->old_values);
        $this->assertSame(['role' => 'superadmin'], $roleLog->new_values);

        $deactivated = $service->toggleActive($updated, $pmo, $request);
        $this->assertFalse($deactivated->is_active);
        $statusLog = AuditLog::query()->where('action', 'user.status_changed')->where('entity_id', (string) $created->getKey())->first();
        $this->assertNotNull($statusLog);
        $this->assertSame(['is_active' => true], $statusLog->old_values);
        $this->assertSame(['is_active' => false], $statusLog->new_values);
    }

    public function test_cannot_demote_or_deactivate_last_active_superadmin(): void
    {
        $pmo = User::create([
            'name' => 'Único PMO',
            'email' => 'pmo@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Superadmin,
            'is_active' => true,
        ]);

        $service = new UserManagementService(new AuditService);
        $request = Request::create('/admin/usuarios', 'PUT');

        $this->expectException(DomainException::class);
        $service->update($pmo, [
            'name' => 'Único PMO',
            'email' => 'pmo@utpl.edu.ec',
            'role' => UserRole::Administrador->value,
        ], $pmo, $request);
    }
}
