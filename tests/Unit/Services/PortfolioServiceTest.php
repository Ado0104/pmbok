<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\User;
use App\Services\AuditService;
use App\Services\PortfolioService;
use DomainException;
use Illuminate\Http\Request;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

class PortfolioServiceTest extends TestCase
{
    use RefreshesMongoDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->refreshMongoDatabase();
    }

    public function test_create_and_update_project_initialize_five_phases_and_audit_changes(): void
    {
        $pmo = User::create([
            'name' => 'Líder PMO',
            'email' => 'pmo@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Superadmin,
            'is_active' => true,
        ]);

        $manager1 = User::create([
            'name' => 'Gerente Uno',
            'email' => 'g1@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Administrador,
            'is_active' => true,
        ]);

        $manager2 = User::create([
            'name' => 'Gerente Dos',
            'email' => 'g2@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Administrador,
            'is_active' => true,
        ]);

        $service = new PortfolioService(new AuditService);
        $request = Request::create('/admin/proyectos', 'POST');

        $project = $service->create([
            'code' => 'prj-100',
            'name' => 'Plataforma Académica',
            'description' => 'Sistema institucional',
            'sponsor_name' => 'Vicerrectorado',
            'manager_id' => (string) $manager1->getKey(),
            'planned_start_date' => '2026-12-01',
            'planned_end_date' => '2027-06-01',
            'budget_preliminary' => 45000,
        ], $pmo, $request);

        $this->assertSame('PRJ-100', $project->code);
        $this->assertSame(ProjectPhase::Inicio, $project->current_phase);
        $this->assertSame(ProjectStatus::Activo, $project->status);
        $this->assertIsArray($project->phases);
        $this->assertCount(5, $project->phases);
        $this->assertTrue(AuditLog::query()->where('action', 'project.created')->where('entity_id', (string) $project->getKey())->exists());

        $updated = $service->update($project, [
            'code' => 'PRJ-100',
            'name' => 'Plataforma Académica v2',
            'description' => 'Actualizada',
            'sponsor_name' => 'Vicerrectorado',
            'manager_id' => (string) $manager2->getKey(),
            'status' => ProjectStatus::EnPausa->value,
            'planned_start_date' => '2026-12-01',
            'planned_end_date' => '2027-07-01',
            'budget_preliminary' => 50000,
        ], $pmo, $request);

        $this->assertSame('Plataforma Académica v2', $updated->name);
        $this->assertSame(ProjectStatus::EnPausa, $updated->status);
        $this->assertTrue(AuditLog::query()->where('action', 'project.manager_assigned')->where('entity_id', (string) $project->getKey())->exists());
    }

    public function test_rejects_assigning_inactive_or_superadmin_as_manager(): void
    {
        $pmo = User::create([
            'name' => 'Líder PMO',
            'email' => 'pmo@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Superadmin,
            'is_active' => true,
        ]);

        $inactiveManager = User::create([
            'name' => 'Gerente Inactivo',
            'email' => 'inactivo@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Administrador,
            'is_active' => false,
        ]);

        $service = new PortfolioService(new AuditService);

        $this->expectException(DomainException::class);
        $service->create([
            'code' => 'PRJ-ERR',
            'name' => 'Proyecto Inválido',
            'sponsor_name' => 'Sponsor',
            'manager_id' => (string) $inactiveManager->getKey(),
        ], $pmo, Request::create('/admin/proyectos', 'POST'));
    }

    public function test_list_for_user_applies_filters_and_isolation(): void
    {
        $pmo = User::create([
            'name' => 'Líder PMO',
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
            'code' => 'PRJ-01',
            'name' => 'Portal Estudiantes',
            'manager_id' => (string) $managerA->getKey(),
            'status' => ProjectStatus::Activo,
            'current_phase' => ProjectPhase::Inicio,
        ]);

        Project::create([
            'code' => 'PRJ-02',
            'name' => 'ERP Contable',
            'manager_id' => (string) $managerB->getKey(),
            'status' => ProjectStatus::EnPausa,
            'current_phase' => ProjectPhase::Planificacion,
        ]);

        $service = new PortfolioService(new AuditService);

        $filtered = $service->listForUser($pmo, ['phase' => 'planificacion', 'status' => 'en_pausa']);
        $this->assertSame(1, $filtered->total());
        $this->assertSame('PRJ-02', $filtered->items()[0]->code);

        $isolated = $service->listForUser($managerA, ['manager_id' => (string) $managerB->getKey()]);
        $this->assertSame(1, $isolated->total());
        $this->assertSame('PRJ-01', $isolated->items()[0]->code);
    }
}
