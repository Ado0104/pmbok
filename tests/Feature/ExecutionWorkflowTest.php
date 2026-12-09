<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\DeliverableAcceptanceStatus;
use App\Enums\IncidentPriority;
use App\Enums\IncidentStatus;
use App\Enums\ProjectPhase;
use App\Enums\TaskStatus;
use App\Enums\UserRole;
use App\Models\ExecutionDeliverable;
use App\Models\ExecutionTask;
use App\Models\Project;
use App\Models\ProjectIncident;
use App\Models\User;
use App\Services\AuditService;
use App\Services\PortfolioService;
use Illuminate\Http\Request;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

class ExecutionWorkflowTest extends TestCase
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
            'code' => 'PRJ-EJW',
            'name' => 'Proyecto Ejecución Feature',
            'sponsor_name' => 'Sponsor TI',
            'manager_id' => (string) $this->managerA->getKey(),
        ], $this->pmo, Request::create('/admin/proyectos', 'POST'));
        $this->project->current_phase = ProjectPhase::Ejecucion;
        $this->project->save();
    }

    public function test_isolation_prevents_external_manager_from_execution_views_and_actions(): void
    {
        $this->actingAs($this->managerB)
            ->get("/proyectos/{$this->project->getKey()}/ejecucion/kanban")
            ->assertStatus(403);

        $this->actingAs($this->pmo)
            ->post("/proyectos/{$this->project->getKey()}/ejecucion/kanban", [
                'code' => 'TSK-1',
                'title' => 'Intento PMO',
                'assignee_name' => 'Alguien',
            ])
            ->assertStatus(403);
    }

    public function test_manager_executes_kanban_incidents_and_deliverable_rejection_cycle(): void
    {
        $this->actingAs($this->managerA)
            ->post("/proyectos/{$this->project->getKey()}/ejecucion/kanban", [
                'code' => 'TSK-01',
                'title' => 'Servicio de reportes',
                'assignee_name' => 'Gerente A',
                'estimated_cost' => 1500,
            ])
            ->assertRedirect("/proyectos/{$this->project->getKey()}/ejecucion/kanban");

        $task = ExecutionTask::query()->where('project_id', (string) $this->project->getKey())->firstOrFail();

        $this->actingAs($this->managerA)
            ->patch("/proyectos/{$this->project->getKey()}/ejecucion/kanban/{$task->getKey()}", [
                'status' => TaskStatus::EnProgreso->value,
                'progress_percent' => 60,
            ])
            ->assertRedirect("/proyectos/{$this->project->getKey()}/ejecucion/kanban");

        $this->actingAs($this->managerA)
            ->post("/proyectos/{$this->project->getKey()}/ejecucion/kanban/{$task->getKey()}/registros", [
                'worker_name' => 'Gerente A',
                'hours' => 10,
                'cost' => 850,
            ])
            ->assertRedirect("/proyectos/{$this->project->getKey()}/ejecucion/kanban");

        $this->actingAs($this->managerA)
            ->get("/proyectos/{$this->project->getKey()}/ejecucion/kanban")
            ->assertStatus(200)
            ->assertSee('$850.00');

        // Incidentes
        $this->actingAs($this->managerA)
            ->post("/proyectos/{$this->project->getKey()}/ejecucion/incidentes", [
                'code' => 'INC-01',
                'title' => 'Error de impresión PDF',
                'priority' => IncidentPriority::Alta->value,
                'origin' => 'cliente',
                'assignee_name' => 'Gerente A',
            ])
            ->assertRedirect("/proyectos/{$this->project->getKey()}/ejecucion/incidentes");

        $incident = ProjectIncident::query()->where('project_id', (string) $this->project->getKey())->firstOrFail();

        $this->actingAs($this->managerA)
            ->put("/proyectos/{$this->project->getKey()}/ejecucion/incidentes/{$incident->getKey()}", [
                'status' => IncidentStatus::Resuelto->value,
                'resolution' => 'Ajustada plantilla de márgenes.',
            ])
            ->assertRedirect("/proyectos/{$this->project->getKey()}/ejecucion/incidentes");

        // Entregables con rechazo que vuelve a trabajo y posterior aceptación
        $this->actingAs($this->managerA)
            ->post("/proyectos/{$this->project->getKey()}/ejecucion/entregables", [
                'code' => 'ENT-01',
                'title' => 'Módulo de exportación',
            ])
            ->assertRedirect("/proyectos/{$this->project->getKey()}/ejecucion/entregables");

        $deliverable = ExecutionDeliverable::query()->where('project_id', (string) $this->project->getKey())->firstOrFail();

        $this->actingAs($this->managerA)
            ->post("/proyectos/{$this->project->getKey()}/ejecucion/entregables/{$deliverable->getKey()}/presentar", [
                'client_name' => 'Sponsor TI',
            ])
            ->assertRedirect("/proyectos/{$this->project->getKey()}/ejecucion/entregables");

        $this->actingAs($this->managerA)
            ->post("/proyectos/{$this->project->getKey()}/ejecucion/entregables/{$deliverable->getKey()}/decidir", [
                'decision' => 'rechazado',
                'client_name' => 'Sponsor TI',
                'comment' => 'Falta firma digital.',
            ])
            ->assertRedirect("/proyectos/{$this->project->getKey()}/ejecucion/entregables");

        $this->assertSame(DeliverableAcceptanceStatus::EnTrabajo, $deliverable->fresh()?->status);

        $this->actingAs($this->managerA)
            ->post("/proyectos/{$this->project->getKey()}/ejecucion/entregables/{$deliverable->getKey()}/presentar", [
                'client_name' => 'Sponsor TI',
            ]);

        $this->actingAs($this->managerA)
            ->post("/proyectos/{$this->project->getKey()}/ejecucion/entregables/{$deliverable->getKey()}/decidir", [
                'decision' => 'aceptado',
                'client_name' => 'Sponsor TI',
                'comment' => 'Aprobado.',
            ])
            ->assertRedirect("/proyectos/{$this->project->getKey()}/ejecucion/entregables");

        $this->assertSame(DeliverableAcceptanceStatus::Aceptado, $deliverable->fresh()?->status);
    }
}
