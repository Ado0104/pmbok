<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\BaselineStatus;
use App\Enums\ChangeRequestStatus;
use App\Enums\DevelopmentApproach;
use App\Enums\ProjectPhase;
use App\Enums\UserRole;
use App\Models\BaselineVersion;
use App\Models\ChangeRequest;
use App\Models\Project;
use App\Models\ProjectPlan;
use App\Models\User;
use App\Services\AuditService;
use App\Services\PortfolioService;
use Illuminate\Http\Request;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

class MonitoringWorkflowTest extends TestCase
{
    use RefreshesMongoDatabase;

    private User $pmo;

    private User $managerA;

    private User $managerB;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();
        $this->refreshMongoDatabase();

        $this->pmo = User::create([
            'name' => 'PMO',
            'email' => 'pmo@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Superadmin,
            'is_active' => true,
        ]);

        $this->managerA = User::create([
            'name' => 'Gerente A',
            'email' => 'ga@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Administrador,
            'is_active' => true,
        ]);

        $this->managerB = User::create([
            'name' => 'Gerente B',
            'email' => 'gb@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Administrador,
            'is_active' => true,
        ]);

        $portfolio = new PortfolioService(new AuditService);
        $this->project = $portfolio->create([
            'code' => 'PRJ-MNT',
            'name' => 'Proyecto Monitoreo Feature',
            'sponsor_name' => 'Sponsor',
            'manager_id' => (string) $this->managerA->getKey(),
        ], $this->pmo, Request::create('/admin/proyectos', 'POST'));
        $this->project->current_phase = ProjectPhase::SeguimientoControl;
        $this->project->save();

        ProjectPlan::create([
            'project_id' => (string) $this->project->getKey(),
            'development_approach' => DevelopmentApproach::Hibrido,
            'approach_rationale' => 'Base',
            'scope_items' => [['code' => 'EDT-1', 'title' => 'Base', 'type' => 'wbs']],
            'schedule_activities' => [['code' => 'ACT-1', 'name' => 'Build', 'start_date' => '2026-12-01', 'end_date' => '2026-12-10', 'is_milestone' => false]],
            'budget_items' => [['code' => 'PRE-01', 'category' => 'Dev', 'description' => 'Base', 'planned_amount' => 20000]],
            'baseline_status' => BaselineStatus::Aprobada,
            'current_baseline_version' => 1,
        ]);

        BaselineVersion::create([
            'project_id' => (string) $this->project->getKey(),
            'version' => 1,
            'reason' => 'Base v1',
            'approved_by_id' => (string) $this->managerA->getKey(),
            'approved_at' => now()->subDays(4)->toIso8601String(),
            'scope_snapshot' => ['items' => []],
            'schedule_snapshot' => ['total_days' => 10],
            'cost_snapshot' => ['total_bac' => 20000.0],
        ]);
    }

    public function test_evm_change_request_versioning_and_lessons_flow_with_rbac(): void
    {
        $this->actingAs($this->managerB)
            ->get("/proyectos/{$this->project->getKey()}/control/evm")
            ->assertStatus(403);

        // EVM
        $this->actingAs($this->managerA)
            ->post("/proyectos/{$this->project->getKey()}/control/evm", [
                'cutoff_date' => '2026-12-08',
                'planned_percent' => 50,
                'earned_percent' => 50,
                'ac' => 9500,
            ])
            ->assertRedirect("/proyectos/{$this->project->getKey()}/control/evm");

        $this->actingAs($this->managerA)
            ->get("/proyectos/{$this->project->getKey()}/control/evm")
            ->assertStatus(200)
            ->assertSee('19,000.00');

        // Solicitud de cambio: gerente solicita, PMO aprueba (gerente no puede aprobarla)
        $this->actingAs($this->managerA)
            ->post("/proyectos/{$this->project->getKey()}/control/cambios", [
                'code' => 'SC-01',
                'title' => 'Módulo de analítica extra',
                'description' => 'Agregar tablero de cohortes',
                'justification' => 'Pedido académico',
                'impact_scope' => '+1 historia',
                'impact_schedule_days' => 4,
                'impact_cost' => 3000,
            ])
            ->assertRedirect("/proyectos/{$this->project->getKey()}/control/cambios");

        $cr = ChangeRequest::query()->where('project_id', (string) $this->project->getKey())->firstOrFail();

        $this->actingAs($this->managerA)
            ->post("/proyectos/{$this->project->getKey()}/control/cambios/{$cr->getKey()}/aprobar")
            ->assertStatus(403);

        $this->actingAs($this->pmo)
            ->post("/proyectos/{$this->project->getKey()}/control/cambios/{$cr->getKey()}/aprobar", [
                'decision_comment' => 'Aprobada v2.',
            ])
            ->assertRedirect("/proyectos/{$this->project->getKey()}/control/cambios");

        $this->assertSame(ChangeRequestStatus::Aprobada, $cr->fresh()?->status);
        $this->assertSame(2, $cr->fresh()?->resulting_baseline_version);

        // Lección aprendida
        $this->actingAs($this->managerA)
            ->post("/proyectos/{$this->project->getKey()}/control/lecciones", [
                'category' => 'Arquitectura',
                'situation' => 'Cambio de alcance',
                'lesson' => 'Aislar módulos analíticos',
                'recommendation' => 'Usar contratos estables',
            ])
            ->assertRedirect("/proyectos/{$this->project->getKey()}/control/lecciones");

        $this->actingAs($this->managerA)
            ->get("/proyectos/{$this->project->getKey()}/control/lecciones")
            ->assertStatus(200)
            ->assertSee('Aislar módulos analíticos');
    }
}
