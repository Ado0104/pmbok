<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Enums\DeliverableAcceptanceStatus;
use App\Enums\IncidentOrigin;
use App\Enums\IncidentPriority;
use App\Enums\IncidentStatus;
use App\Enums\ProjectPhase;
use App\Enums\TaskStatus;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\User;
use App\Services\AuditService;
use App\Services\ExecutionDeliverableService;
use App\Services\ExecutionTaskService;
use App\Services\IncidentService;
use App\Services\PhaseEngineService;
use App\Services\PortfolioService;
use DomainException;
use Illuminate\Http\Request;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

class ExecutionServicesTest extends TestCase
{
    use RefreshesMongoDatabase;

    private User $pmo;

    private User $manager;

    private Project $project;

    private ExecutionTaskService $taskService;

    private IncidentService $incidentService;

    private ExecutionDeliverableService $deliverableService;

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

        $this->manager = User::create([
            'name' => 'Gerente Eje',
            'email' => 'eje@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Administrador,
            'is_active' => true,
        ]);

        $audit = new AuditService;
        $portfolio = new PortfolioService($audit);
        $phaseEngine = new PhaseEngineService($audit, $portfolio);

        $this->project = $portfolio->create([
            'code' => 'PRJ-EJE-1',
            'name' => 'Sistema Ejecución',
            'sponsor_name' => 'Sponsor Eje',
            'manager_id' => (string) $this->manager->getKey(),
        ], $this->pmo, Request::create('/admin/proyectos', 'POST'));
        $this->project->current_phase = ProjectPhase::Ejecucion;
        $this->project->save();

        $this->taskService = new ExecutionTaskService($audit, $phaseEngine);
        $this->incidentService = new IncidentService($audit);
        $this->deliverableService = new ExecutionDeliverableService($audit, $phaseEngine);
    }

    public function test_kanban_tasks_and_work_logs_aggregate_ac_and_sync_deliverable(): void
    {
        $req = Request::create('/proyectos/ejecucion/kanban', 'POST');

        $t1 = $this->taskService->create($this->project, [
            'code' => 'TSK-01',
            'title' => 'Backend Auth',
            'assignee_name' => 'Ana Pérez',
            'estimated_cost' => 1000,
        ], $this->manager, $req);

        $this->taskService->create($this->project, [
            'code' => 'TSK-02',
            'title' => 'Frontend Kanban',
            'assignee_name' => 'Luis Gómez',
            'status' => TaskStatus::EnProgreso->value,
            'progress_percent' => 50,
            'estimated_cost' => 800,
        ], $this->manager, $req);

        $this->taskService->updateProgress($this->project, $t1, [
            'status' => TaskStatus::Completada->value,
            'progress_percent' => 80,
        ], $this->manager, $req);

        $this->taskService->logWork($this->project, $t1, [
            'worker_name' => 'Ana Pérez',
            'hours' => 12.5,
            'cost' => 750.0,
            'note' => 'Sprint 1',
        ], $this->manager, $req);

        $summary = $this->taskService->summary($this->project);
        $this->assertSame(2, $summary['total_tasks']);
        $this->assertSame(1, $summary['completed_tasks']);
        $this->assertSame(75.0, $summary['average_progress_percent']);
        $this->assertSame(12.5, $summary['actual_hours']);
        $this->assertSame(750.0, $summary['actual_cost']);

        $this->project->refresh();
        $this->assertTrue($this->isDeliverableCompleted('EJE-TAREAS-COSTOS'));
    }

    public function test_rejected_deliverable_returns_to_work_with_reason_and_requires_resubmission(): void
    {
        $req = Request::create('/proyectos/ejecucion/entregables', 'POST');

        $del = $this->deliverableService->create($this->project, [
            'code' => 'ENT-01',
            'title' => 'Módulo Reportes',
            'acceptance_criteria' => 'Exportar en menos de 2s',
        ], $this->manager, $req);

        $this->deliverableService->submitToClient($this->project, $del, 'Sponsor Cliente', $this->manager, $req);
        $this->assertSame(DeliverableAcceptanceStatus::Presentado, $del->fresh()?->status);

        // Rechazo devuelve a EnTrabajo con motivo obligatorio
        $rejected = $this->deliverableService->decideClientAcceptance(
            $this->project,
            $del,
            'rechazado',
            'Sponsor Cliente',
            'Falta filtro por rango de fechas.',
            $this->manager,
            $req,
        );

        $this->assertSame(DeliverableAcceptanceStatus::EnTrabajo, $rejected->status);
        $this->assertSame('Falta filtro por rango de fechas.', $rejected->last_rejection_reason);
        $this->project->refresh();
        $this->assertFalse($this->isDeliverableCompleted('EJE-ENTREGABLES'));

        // Re-presentar y aceptar completa EJE-ENTREGABLES
        $this->deliverableService->submitToClient($this->project, $rejected, 'Sponsor Cliente', $this->manager, $req);
        $accepted = $this->deliverableService->decideClientAcceptance(
            $this->project,
            $rejected,
            'aceptado',
            'Sponsor Cliente',
            'Validado conforme.',
            $this->manager,
            $req,
        );

        $this->assertSame(DeliverableAcceptanceStatus::Aceptado, $accepted->status);
        $this->assertNull($accepted->last_rejection_reason);
        $this->project->refresh();
        $this->assertTrue($this->isDeliverableCompleted('EJE-ENTREGABLES'));
    }

    public function test_incident_resolution_requires_explanation(): void
    {
        $req = Request::create('/proyectos/ejecucion/incidentes', 'POST');

        $incident = $this->incidentService->create($this->project, [
            'code' => 'INC-01',
            'title' => 'Fallo de validación móvil',
            'priority' => IncidentPriority::Alta->value,
            'origin' => IncidentOrigin::Cliente->value,
            'assignee_name' => 'Ana Pérez',
        ], $this->manager, $req);

        try {
            $this->incidentService->update($this->project, $incident, [
                'status' => IncidentStatus::Resuelto->value,
                'resolution' => '',
            ], $this->manager, $req);
            $this->fail('Debió exigir descripción de resolución.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('resolución', $e->getMessage());
        }

        $resolved = $this->incidentService->update($this->project, $incident, [
            'status' => IncidentStatus::Resuelto->value,
            'resolution' => 'Corregido en validación de formulario.',
        ], $this->manager, $req);

        $this->assertSame(IncidentStatus::Resuelto, $resolved->status);
        $this->assertNotNull($resolved->resolved_at);
    }

    private function isDeliverableCompleted(string $code): bool
    {
        $deliverables = $this->project->phases[ProjectPhase::Ejecucion->value]['deliverables'] ?? [];
        foreach ($deliverables as $item) {
            if (($item['code'] ?? null) === $code) {
                return (bool) ($item['completed'] ?? false);
            }
        }

        return false;
    }
}
