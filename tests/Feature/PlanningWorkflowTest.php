<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\BaselineStatus;
use App\Enums\DevelopmentApproach;
use App\Enums\ProjectPhase;
use App\Enums\UserRole;
use App\Models\BaselineVersion;
use App\Models\Project;
use App\Models\ProjectPlan;
use App\Models\User;
use App\Services\AuditService;
use App\Services\PortfolioService;
use Illuminate\Http\Request;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

class PlanningWorkflowTest extends TestCase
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
            'name' => 'Líder PMO',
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
            'code' => 'PRJ-PLAN',
            'name' => 'Sistema PMBOK Planificación',
            'sponsor_name' => 'Decanato TI',
            'manager_id' => (string) $this->managerA->getKey(),
        ], $this->pmo, Request::create('/admin/proyectos', 'POST'));

        $this->project->current_phase = ProjectPhase::Planificacion;
        $this->project->save();
    }

    public function test_isolation_prevents_external_manager_and_superadmin_mutation(): void
    {
        $this->actingAs($this->managerB)
            ->get("/proyectos/{$this->project->getKey()}/planificacion")
            ->assertStatus(403);

        $this->actingAs($this->pmo)
            ->get("/proyectos/{$this->project->getKey()}/planificacion")
            ->assertStatus(200)
            ->assertSee('Modo solo lectura');

        $this->actingAs($this->pmo)
            ->put("/proyectos/{$this->project->getKey()}/planificacion/enfoque-alcance", [
                'development_approach' => DevelopmentApproach::Agil->value,
                'approach_rationale' => 'Intento PMO',
                'scope_items' => [['code' => 'S-1', 'title' => 'Item', 'type' => 'story']],
            ])
            ->assertStatus(403);
    }

    public function test_manager_can_complete_planning_approve_and_freeze_baselines(): void
    {
        $this->actingAs($this->managerA)
            ->put("/proyectos/{$this->project->getKey()}/planificacion/enfoque-alcance", [
                'development_approach' => DevelopmentApproach::Hibrido->value,
                'approach_rationale' => 'Sprints de producto con hitos fijos.',
                'scope_items' => [
                    ['code' => 'EDT-1', 'title' => 'Arquitectura Base', 'type' => 'wbs', 'estimated_hours' => 30, 'planned_cost' => 2400],
                ],
            ])
            ->assertRedirect("/proyectos/{$this->project->getKey()}/planificacion");

        $this->actingAs($this->managerA)
            ->put("/proyectos/{$this->project->getKey()}/planificacion/cronograma-costos", [
                'schedule_activities' => [
                    ['code' => 'ACT-1', 'name' => 'Diseño técnico', 'start_date' => '2026-12-10', 'end_date' => '2026-12-16', 'is_milestone' => '0', 'scope_item_code' => 'EDT-1'],
                    ['code' => 'H-1', 'name' => 'Cierre diseño', 'start_date' => '2026-12-17', 'end_date' => '2026-12-17', 'dependency_code' => 'ACT-1', 'is_milestone' => '1'],
                ],
                'budget_items' => [
                    ['code' => 'P-01', 'category' => 'Ingeniería', 'description' => 'Desarrollo', 'planned_amount' => 14000],
                    ['code' => 'P-02', 'category' => 'Calidad', 'description' => 'Pruebas QA', 'planned_amount' => 3000],
                ],
            ])
            ->assertRedirect("/proyectos/{$this->project->getKey()}/planificacion");

        $this->actingAs($this->managerA)
            ->put("/proyectos/{$this->project->getKey()}/planificacion/equipo-calidad", [
                'raci_entries' => [
                    ['deliverable_or_activity' => 'EDT-1', 'role_name' => 'Líder Técnico', 'responsible_name' => 'Sofía León', 'raci' => 'R'],
                ],
                'communication_plans' => [
                    ['audience' => 'Sponsor', 'channel' => 'Reunión ejecutiva', 'frequency' => 'Quincenal', 'owner' => 'Gerente A', 'content_purpose' => 'Hitos y costos'],
                ],
                'quality_criteria' => [
                    ['deliverable_name' => 'Arquitectura Base', 'metric' => 'Cobertura', 'acceptance_criteria' => '>= 80%', 'verification_method' => 'CI + PHPUnit'],
                ],
            ])
            ->assertRedirect("/proyectos/{$this->project->getKey()}/planificacion");

        $this->actingAs($this->managerA)
            ->post("/proyectos/{$this->project->getKey()}/planificacion/riesgos", [
                'code' => 'RSK-01',
                'title' => 'Retraso en entorno de pruebas',
                'category' => 'Infraestructura',
                'probability' => 3,
                'impact' => 4,
                'response_strategy' => 'Aprovisionar contenedores con anticipación.',
                'owner_name' => 'Gerente A',
            ])
            ->assertRedirect("/proyectos/{$this->project->getKey()}/planificacion/riesgos");

        $this->actingAs($this->managerA)
            ->post("/proyectos/{$this->project->getKey()}/planificacion/aprobar-lineas-base", [
                'approval_comment' => 'Líneas base listas para ejecución.',
            ])
            ->assertRedirect("/proyectos/{$this->project->getKey()}/planificacion");

        $this->actingAs($this->managerA)
            ->get("/proyectos/{$this->project->getKey()}/planificacion")
            ->assertStatus(200)
            ->assertSee('Líneas base congeladas (v1)')
            ->assertSee('17,000.00')
            ->assertSee('Diagrama de Gantt');

        $version = BaselineVersion::query()->where('project_id', (string) $this->project->getKey())->first();
        $this->assertNotNull($version);
        $this->assertSame(1, $version->version);
        $this->assertSame(17000.0, $version->cost_snapshot['total_bac']);

        // Edición directa bloqueada tras congelación
        $this->actingAs($this->managerA)
            ->put("/proyectos/{$this->project->getKey()}/planificacion/enfoque-alcance", [
                'development_approach' => DevelopmentApproach::Agil->value,
                'approach_rationale' => 'Cambio directo no permitido',
                'scope_items' => [['code' => 'EDT-X', 'title' => 'Nuevo', 'type' => 'story']],
            ])
            ->assertSessionHasErrors('planning');

        $this->project->refresh();
        $this->assertSame(BaselineStatus::Aprobada->value, ProjectPlan::query()->where('project_id', (string) $this->project->getKey())->first()?->baseline_status->value);
    }
}
