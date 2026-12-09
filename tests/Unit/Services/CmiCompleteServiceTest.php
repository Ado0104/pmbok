<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Enums\HealthSignal;
use App\Enums\ProjectPhase;
use App\Enums\UserRole;
use App\Models\BaselineVersion;
use App\Models\EvmSnapshot;
use App\Models\ExecutionDeliverable;
use App\Models\ExecutionTask;
use App\Models\LessonLearned;
use App\Models\Project;
use App\Models\ProjectRisk;
use App\Models\User;
use App\Services\AuditService;
use App\Services\CmiService;
use App\Services\KpiThresholdService;
use App\Services\PhaseEngineService;
use App\Services\PortfolioService;
use Illuminate\Http\Request;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

class CmiCompleteServiceTest extends TestCase
{
    use RefreshesMongoDatabase;

    private User $pmo;

    private User $manager;

    private Project $project;

    private CmiService $cmi;

    private KpiThresholdService $thresholds;

    protected function setUp(): void
    {
        parent::setUp();
        $this->refreshMongoDatabase();

        $this->pmo = User::create([
            'name' => 'PMO',
            'email' => 'pmo@utpl.edu.ec',
            'password' => 'Clave123!',
            'role' => UserRole::Superadmin,
            'is_active' => true,
        ]);

        $this->manager = User::create([
            'name' => 'Gerente BSC',
            'email' => 'bsc@utpl.edu.ec',
            'password' => 'Clave123!',
            'role' => UserRole::Administrador,
            'is_active' => true,
        ]);

        $audit = new AuditService;
        $portfolio = new PortfolioService($audit);
        $phaseEngine = new PhaseEngineService($audit, $portfolio);
        $this->thresholds = new KpiThresholdService($audit);
        $this->cmi = new CmiService($phaseEngine, $this->thresholds);

        $this->project = $portfolio->create([
            'code' => 'PRJ-BSC',
            'name' => 'Proyecto BSC Completo',
            'sponsor_name' => 'Sponsor',
            'manager_id' => (string) $this->manager->getKey(),
            'budget_preliminary' => 20000,
        ], $this->pmo, Request::create('/admin/proyectos', 'POST'));
        $this->project->current_phase = ProjectPhase::SeguimientoControl;
        $this->project->save();
    }

    public function test_bsc_metrics_ranking_and_dynamic_threshold_reaction(): void
    {
        BaselineVersion::create([
            'project_id' => (string) $this->project->getKey(),
            'version' => 1,
            'reason' => 'Base v1',
            'approved_by_id' => (string) $this->manager->getKey(),
            'approved_at' => now()->subDays(10)->toIso8601String(),
            'scope_snapshot' => ['items' => []],
            'schedule_snapshot' => ['activities' => []],
            'cost_snapshot' => ['total_bac' => 20000.0],
        ]);

        EvmSnapshot::create([
            'project_id' => (string) $this->project->getKey(),
            'cutoff_date' => '2026-12-08',
            'baseline_version' => 1,
            'bac' => 20000.0,
            'planned_percent' => 50.0,
            'earned_percent' => 45.0,
            'pv' => 10000.0,
            'ev' => 9000.0,
            'ac' => 9800.0,
            'cv' => -800.0,
            'sv' => -1000.0,
            'cpi' => 0.9184,
            'spi' => 0.9,
            'eac' => 21777.0,
            'etc' => 11977.0,
            'vac' => -1777.0,
            'cost_signal' => HealthSignal::Amarillo,
            'schedule_signal' => HealthSignal::Amarillo,
            'overall_signal' => HealthSignal::Amarillo,
            'recorded_by_id' => (string) $this->manager->getKey(),
        ]);

        ExecutionTask::create([
            'project_id' => (string) $this->project->getKey(),
            'code' => 'TSK-1',
            'title' => 'Avance',
            'assignee_name' => $this->manager->name,
            'status' => 'en_progreso',
            'progress_percent' => 45,
            'actual_hours' => 42.0,
            'actual_cost' => 9800.0,
        ]);

        ExecutionDeliverable::create([
            'project_id' => (string) $this->project->getKey(),
            'code' => 'ENT-1',
            'title' => 'Incremento 1',
            'status' => 'aceptado',
        ]);

        ProjectRisk::create([
            'project_id' => (string) $this->project->getKey(),
            'code' => 'R-1',
            'title' => 'Riesgo medio',
            'category' => 'Técnico',
            'probability' => 2,
            'impact' => 3,
            'severity' => 6,
            'response_strategy' => 'Monitorear',
            'owner_name' => $this->manager->name,
            'status' => 'identificado',
        ]);

        LessonLearned::create([
            'project_id' => (string) $this->project->getKey(),
            'phase' => ProjectPhase::SeguimientoControl->value,
            'category' => 'Técnica',
            'situation' => 'Integración',
            'lesson' => 'Pruebas tempranas',
            'recommendation' => 'Mantener CI',
            'author_name' => $this->manager->name,
            'recorded_by_id' => (string) $this->manager->getKey(),
        ]);

        $summary = $this->cmi->projectSummary($this->project);
        $this->assertSame(HealthSignal::Amarillo, $summary['signal']);
        $this->assertSame(20000.0, $summary['financials']['bac']);
        $this->assertSame(9800.0, $summary['financials']['ac']);
        $this->assertCount(1, $summary['trends']);
        $this->assertCount(3, $summary['bsc']['financiera']);
        $this->assertCount(4, $summary['bsc']['procesos']);

        $portfolioSummary = $this->cmi->portfolioSummary();
        $this->assertSame(20000.0, $portfolioSummary['totals']['total_bac']);
        $this->assertSame(9800.0, $portfolioSummary['totals']['total_ac']);
        $this->assertCount(1, $portfolioSummary['ranking']);

        // Subir umbral amarillo de CPI a 0.93 convierte CPI 0.9184 en Rojo inmediatamente
        $this->thresholds->update([
            'cpi_green_min' => 0.98,
            'cpi_yellow_min' => 0.93,
            'spi_green_min' => 0.95,
            'spi_yellow_min' => 0.85,
            'days_yellow_min' => 15,
            'days_red_min' => 30,
            'high_risks_yellow_min' => 1,
            'high_risks_red_min' => 3,
            'client_incidents_yellow_min' => 1,
            'client_incidents_red_min' => 3,
            'satisfaction_green_min' => 4.0,
            'satisfaction_yellow_min' => 3.0,
        ], $this->pmo, Request::create('/admin/cmi/umbrales', 'PUT'));

        $afterUpdate = $this->cmi->projectSummary($this->project);
        $this->assertSame(HealthSignal::Rojo, $afterUpdate['signal']);
    }
}
