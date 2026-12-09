<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Enums\BaselineStatus;
use App\Enums\DevelopmentApproach;
use App\Enums\ProjectPhase;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\User;
use App\Services\AuditService;
use App\Services\PhaseEngineService;
use App\Services\PlanningService;
use App\Services\PortfolioService;
use App\Services\RiskService;
use DomainException;
use Illuminate\Http\Request;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

class PlanningServiceTest extends TestCase
{
    use RefreshesMongoDatabase;

    private User $pmo;

    private User $manager;

    private Project $project;

    private PlanningService $planningService;

    private RiskService $riskService;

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

        $this->manager = User::create([
            'name' => 'Gerente Plan',
            'email' => 'gerente@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Administrador,
            'is_active' => true,
        ]);

        $audit = new AuditService;
        $portfolio = new PortfolioService($audit);
        $phaseEngine = new PhaseEngineService($audit, $portfolio);

        $this->project = $portfolio->create([
            'code' => 'PRJ-PLA-1',
            'name' => 'Plataforma Académica',
            'sponsor_name' => 'Vicerrectorado',
            'manager_id' => (string) $this->manager->getKey(),
        ], $this->pmo, Request::create('/admin/proyectos', 'POST'));
        $this->project->current_phase = ProjectPhase::Planificacion;
        $this->project->save();

        $this->planningService = new PlanningService($audit, $phaseEngine);
        $this->riskService = new RiskService($audit, $this->planningService);
    }

    public function test_complete_planning_flow_freezes_baselines_and_creates_v1_snapshot(): void
    {
        $request = Request::create('/proyectos/planificacion', 'PUT');

        $this->planningService->saveScopeApproach($this->project, [
            'development_approach' => DevelopmentApproach::Hibrido->value,
            'approach_rationale' => 'Entregas ágiles quincenales con hitos de contrato.',
            'scope_items' => [
                ['code' => 'EDT-1', 'title' => 'Módulo de autenticación', 'type' => 'wbs', 'estimated_hours' => 40, 'planned_cost' => 3000],
                ['code' => 'EDT-2', 'title' => 'Panel CMI', 'type' => 'story', 'parent_code' => 'EDT-1', 'estimated_hours' => 60, 'planned_cost' => 5000],
            ],
        ], $this->manager, $request);

        $this->project->refresh();
        $this->assertTrue($this->isDeliverableCompleted('PLA-ENFOQUE'));

        $plan = $this->planningService->saveScheduleAndBudget($this->project, [
            'schedule_activities' => [
                ['code' => 'ACT-1', 'name' => 'Diseño arquitectura', 'start_date' => '2026-12-10', 'end_date' => '2026-12-18', 'is_milestone' => false, 'scope_item_code' => 'EDT-1'],
                ['code' => 'HITO-1', 'name' => 'Aprobación arquitectura', 'start_date' => '2026-12-19', 'end_date' => '2026-12-19', 'dependency_code' => 'ACT-1', 'is_milestone' => true, 'scope_item_code' => 'EDT-1'],
            ],
            'budget_items' => [
                ['code' => 'PRE-01', 'category' => 'Desarrollo', 'description' => 'Horas ingeniería', 'planned_amount' => 12000],
                ['code' => 'PRE-02', 'category' => 'QA y nube', 'description' => 'Infraestructura CI', 'planned_amount' => 3500],
            ],
        ], $this->manager, $request);

        $this->assertSame(15500.0, $plan->totalBudgetAtCompletion());
        $timeline = $this->planningService->buildGanttTimeline($plan);
        $this->assertSame('2026-12-10', $timeline['min_date']);
        $this->assertSame('2026-12-19', $timeline['max_date']);
        $this->assertSame(10, $timeline['total_days']);
        $this->assertCount(2, $timeline['bars']);

        $this->planningService->saveGovernance($this->project, [
            'raci_entries' => [
                ['deliverable_or_activity' => 'EDT-1', 'role_name' => 'Arquitecto', 'responsible_name' => 'Ana Mora', 'raci' => 'R'],
                ['deliverable_or_activity' => 'HITO-1', 'role_name' => 'PMO', 'responsible_name' => 'Luis Vera', 'raci' => 'A'],
            ],
            'communication_plans' => [
                ['audience' => 'Sponsor', 'channel' => 'Informe semanal', 'frequency' => 'Semanal', 'owner' => 'Gerente Plan', 'content_purpose' => 'Estado y riesgos'],
            ],
            'quality_criteria' => [
                ['deliverable_name' => 'Módulo auth', 'metric' => 'Cobertura de pruebas', 'acceptance_criteria' => '>= 80% y WCAG AA', 'verification_method' => 'PHPUnit + revisión UI'],
            ],
        ], $this->manager, $request);

        $this->riskService->create($this->project, [
            'code' => 'RSK-01',
            'title' => 'Rotación de desarrollador clave',
            'category' => 'Equipo',
            'probability' => 3,
            'impact' => 4,
            'response_strategy' => 'Mitigar mediante documentación y pair programming.',
            'owner_name' => 'Gerente Plan',
        ], $this->manager, $request);

        $this->project->refresh();
        $this->assertTrue($this->isDeliverableCompleted('PLA-RACI-RIESGOS'));
        $this->assertFalse($this->isDeliverableCompleted('PLA-CRONOGRAMA-COSTOS'));

        $approved = $this->planningService->approveBaseline($this->project, 'Líneas base v1 acordadas con PMO.', $this->manager, $request);

        $this->assertSame(BaselineStatus::Aprobada, $approved->baseline_status);
        $this->assertSame(1, $approved->current_baseline_version);
        $this->project->refresh();
        $this->assertTrue($this->isDeliverableCompleted('PLA-CRONOGRAMA-COSTOS'));

        $versions = $this->planningService->baselineVersionsForProject($this->project);
        $this->assertCount(1, $versions);
        $this->assertSame(15500.0, $versions->first()?->cost_snapshot['total_bac']);
        $this->assertTrue(AuditLog::query()->where('action', 'planning.baseline_approved')->exists());

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('congeladas');

        $this->planningService->saveScopeApproach($this->project, [
            'development_approach' => DevelopmentApproach::Agil->value,
            'approach_rationale' => 'Intento directo',
            'scope_items' => [
                ['code' => 'EDT-9', 'title' => 'Cambio no autorizado', 'type' => 'story'],
            ],
        ], $this->manager, $request);
    }

    public function test_schedule_validation_rejects_inverted_dates_and_unknown_dependencies(): void
    {
        $request = Request::create('/proyectos/planificacion', 'PUT');

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('fecha de fin anterior');

        $this->planningService->saveScheduleAndBudget($this->project, [
            'schedule_activities' => [
                ['code' => 'ACT-1', 'name' => 'Invertida', 'start_date' => '2026-12-20', 'end_date' => '2026-12-10'],
            ],
            'budget_items' => [
                ['code' => 'B-1', 'category' => 'Dev', 'description' => 'Horas', 'planned_amount' => 1000],
            ],
        ], $this->manager, $request);
    }

    public function test_approve_baseline_fails_when_risks_are_missing(): void
    {
        $request = Request::create('/proyectos/planificacion', 'PUT');

        $this->planningService->saveScopeApproach($this->project, [
            'development_approach' => DevelopmentApproach::Predictivo->value,
            'approach_rationale' => 'Alcance fijo',
            'scope_items' => [['code' => 'W-1', 'title' => 'Entrega', 'type' => 'wbs']],
        ], $this->manager, $request);

        $this->planningService->saveScheduleAndBudget($this->project, [
            'schedule_activities' => [['code' => 'A-1', 'name' => 'Análisis', 'start_date' => '2026-12-10', 'end_date' => '2026-12-12']],
            'budget_items' => [['code' => 'B-1', 'category' => 'Equipo', 'description' => 'Equipo', 'planned_amount' => 5000]],
        ], $this->manager, $request);

        $this->planningService->saveGovernance($this->project, [
            'raci_entries' => [['deliverable_or_activity' => 'W-1', 'role_name' => 'PM', 'responsible_name' => 'Ana', 'raci' => 'A']],
            'communication_plans' => [['audience' => 'Cliente', 'channel' => 'Correo', 'frequency' => 'Quincenal', 'owner' => 'PM', 'content_purpose' => 'Avance']],
            'quality_criteria' => [['deliverable_name' => 'W-1', 'metric' => 'Bugs', 'acceptance_criteria' => '0 críticos', 'verification_method' => 'QA']],
        ], $this->manager, $request);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('riesgo');

        $this->planningService->approveBaseline($this->project, null, $this->manager, $request);
    }

    private function isDeliverableCompleted(string $code): bool
    {
        $deliverables = $this->project->phases[ProjectPhase::Planificacion->value]['deliverables'] ?? [];
        foreach ($deliverables as $item) {
            if (($item['code'] ?? null) === $code) {
                return (bool) ($item['completed'] ?? false);
            }
        }

        return false;
    }
}
