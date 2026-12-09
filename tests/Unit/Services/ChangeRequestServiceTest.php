<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Enums\BaselineStatus;
use App\Enums\ChangeRequestStatus;
use App\Enums\DevelopmentApproach;
use App\Enums\ProjectPhase;
use App\Enums\UserRole;
use App\Models\BaselineVersion;
use App\Models\Project;
use App\Models\ProjectPlan;
use App\Models\User;
use App\Services\AuditService;
use App\Services\ChangeRequestService;
use App\Services\LessonLearnedService;
use App\Services\PhaseEngineService;
use App\Services\PlanningService;
use App\Services\PortfolioService;
use Illuminate\Http\Request;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

class ChangeRequestServiceTest extends TestCase
{
    use RefreshesMongoDatabase;

    private User $pmo;

    private User $manager;

    private Project $project;

    private ChangeRequestService $crService;

    private LessonLearnedService $lessonService;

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
            'name' => 'Gerente Cambios',
            'email' => 'cr@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Administrador,
            'is_active' => true,
        ]);

        $audit = new AuditService;
        $portfolio = new PortfolioService($audit);
        $phaseEngine = new PhaseEngineService($audit, $portfolio);
        $planningService = new PlanningService($audit, $phaseEngine);

        $this->project = $portfolio->create([
            'code' => 'PRJ-CR',
            'name' => 'Proyecto Cambios',
            'sponsor_name' => 'Sponsor',
            'manager_id' => (string) $this->manager->getKey(),
        ], $this->pmo, Request::create('/admin/proyectos', 'POST'));
        $this->project->current_phase = ProjectPhase::SeguimientoControl;
        $this->project->save();

        ProjectPlan::create([
            'project_id' => (string) $this->project->getKey(),
            'development_approach' => DevelopmentApproach::Hibrido,
            'approach_rationale' => 'Base',
            'scope_items' => [['code' => 'EDT-1', 'title' => 'Base', 'type' => 'wbs']],
            'schedule_activities' => [['code' => 'ACT-1', 'name' => 'Build', 'start_date' => '2026-12-01', 'end_date' => '2026-12-10', 'is_milestone' => false]],
            'budget_items' => [['code' => 'PRE-01', 'category' => 'Dev', 'description' => 'Base', 'planned_amount' => 10000]],
            'baseline_status' => BaselineStatus::Aprobada,
            'current_baseline_version' => 1,
        ]);

        BaselineVersion::create([
            'project_id' => (string) $this->project->getKey(),
            'version' => 1,
            'reason' => 'Base inicial',
            'approved_by_id' => (string) $this->manager->getKey(),
            'approved_at' => now()->subDays(5)->toIso8601String(),
            'scope_snapshot' => ['items' => [['code' => 'EDT-1', 'title' => 'Base']]],
            'schedule_snapshot' => ['total_days' => 10],
            'cost_snapshot' => ['total_bac' => 10000.0],
        ]);

        $this->crService = new ChangeRequestService($audit, $phaseEngine, $planningService);
        $this->lessonService = new LessonLearnedService($audit, $this->crService);
    }

    public function test_approving_change_request_creates_v2_baseline_preserving_v1_history(): void
    {
        $req = Request::create('/proyectos/control/cambios', 'POST');

        $cr = $this->crService->create($this->project, [
            'code' => 'SC-01',
            'title' => 'Módulo de firma electrónica',
            'description' => 'Incluir firma PKCS12',
            'justification' => 'Exigencia normativa',
            'impact_scope' => 'Nuevo módulo de firma',
            'impact_schedule_days' => 5,
            'impact_cost' => 2500,
        ], $this->manager, $req);

        $this->assertSame(1, $this->crService->pendingCount($this->project));

        $approved = $this->crService->approve($this->project, $cr, 'Aprobado en comité.', $this->pmo, $req);

        $this->assertSame(ChangeRequestStatus::Aprobada, $approved->status);
        $this->assertSame(2, $approved->resulting_baseline_version);
        $this->assertSame(0, $this->crService->pendingCount($this->project));

        $versions = BaselineVersion::query()->where('project_id', (string) $this->project->getKey())->orderBy('version')->get();
        $this->assertCount(2, $versions);
        $this->assertSame(10000.0, $versions[0]->cost_snapshot['total_bac']);
        $this->assertSame(12500.0, $versions[1]->cost_snapshot['total_bac']);

        $this->lessonService->record($this->project, [
            'category' => 'Normativa',
            'situation' => 'Cambio regulatorio tardío',
            'lesson' => 'Validar requisitos legales en Inicio',
            'recommendation' => 'Checklist regulatorio obligatorio.',
        ], $this->manager, $req);

        $this->project->refresh();
        $deliverables = $this->project->phases[ProjectPhase::SeguimientoControl->value]['deliverables'] ?? [];
        $completed = false;
        foreach ($deliverables as $d) {
            if (($d['code'] ?? null) === 'SEG-RIESGOS-CAMBIOS') {
                $completed = (bool) ($d['completed'] ?? false);
            }
        }
        $this->assertTrue($completed);
    }
}
