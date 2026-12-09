<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Enums\HealthSignal;
use App\Enums\ProjectPhase;
use App\Enums\UserRole;
use App\Models\BaselineVersion;
use App\Models\Project;
use App\Models\User;
use App\Services\AuditService;
use App\Services\EvmService;
use App\Services\ExecutionTaskService;
use App\Services\PhaseEngineService;
use App\Services\PortfolioService;
use Illuminate\Http\Request;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

class EvmServiceTest extends TestCase
{
    use RefreshesMongoDatabase;

    private User $pmo;

    private User $manager;

    private Project $project;

    private EvmService $evmService;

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
            'name' => 'Gerente EVM',
            'email' => 'evm@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Administrador,
            'is_active' => true,
        ]);

        $audit = new AuditService;
        $portfolio = new PortfolioService($audit);
        $phaseEngine = new PhaseEngineService($audit, $portfolio);
        $taskService = new ExecutionTaskService($audit, $phaseEngine);

        $this->project = $portfolio->create([
            'code' => 'PRJ-EVM',
            'name' => 'Proyecto EVM',
            'sponsor_name' => 'Sponsor',
            'manager_id' => (string) $this->manager->getKey(),
            'budget_preliminary' => 10000,
        ], $this->pmo, Request::create('/admin/proyectos', 'POST'));
        $this->project->current_phase = ProjectPhase::SeguimientoControl;
        $this->project->save();

        BaselineVersion::create([
            'project_id' => (string) $this->project->getKey(),
            'version' => 1,
            'reason' => 'Base v1',
            'approved_by_id' => (string) $this->manager->getKey(),
            'approved_at' => now()->toIso8601String(),
            'scope_snapshot' => ['items' => []],
            'schedule_snapshot' => ['activities' => []],
            'cost_snapshot' => ['total_bac' => 10000.0],
        ]);

        $this->evmService = new EvmService($audit, $phaseEngine, $taskService);
    }

    public function test_evm_formulas_match_known_numerical_benchmarks(): void
    {
        // Caso negativo conocido: BAC=10000, PV=5000 (50%), EV=4000 (40%), AC=5000
        // Esperado: CV=-1000, SV=-1000, CPI=0.8, SPI=0.8, EAC=12500, ETC=7500, VAC=-2500 (Rojo)
        $red = $this->evmService->calculateMetrics(10000.0, 50.0, 40.0, 5000.0);

        $this->assertSame(5000.0, $red['pv']);
        $this->assertSame(4000.0, $red['ev']);
        $this->assertSame(5000.0, $red['ac']);
        $this->assertSame(-1000.0, $red['cv']);
        $this->assertSame(-1000.0, $red['sv']);
        $this->assertSame(0.8, $red['cpi']);
        $this->assertSame(0.8, $red['spi']);
        $this->assertSame(12500.0, $red['eac']);
        $this->assertSame(7500.0, $red['etc']);
        $this->assertSame(-2500.0, $red['vac']);
        $this->assertSame(HealthSignal::Rojo, $red['overall_signal']);

        // Caso positivo conocido: BAC=20000, PV=10000 (50%), EV=10000 (50%), AC=9500
        $green = $this->evmService->calculateMetrics(20000.0, 50.0, 50.0, 9500.0);
        $this->assertSame(500.0, $green['cv']);
        $this->assertSame(0.0, $green['sv']);
        $this->assertSame(1.0526, $green['cpi']);
        $this->assertSame(1.0, $green['spi']);
        $this->assertSame(19000.0, $green['eac']);
        $this->assertSame(9500.0, $green['etc']);
        $this->assertSame(1000.0, $green['vac']);
        $this->assertSame(HealthSignal::Verde, $green['overall_signal']);
    }

    public function test_recording_evm_snapshot_persists_and_completes_seg_evm_deliverable(): void
    {
        $req = Request::create('/proyectos/control/evm', 'POST');

        $snapshot = $this->evmService->recordSnapshot($this->project, [
            'cutoff_date' => '2026-12-08',
            'planned_percent' => 50,
            'earned_percent' => 45,
            'ac' => 5000,
            'notes' => 'Corte mensual diciembre',
        ], $this->manager, $req);

        $this->assertSame(4500.0, $snapshot->ev);
        $this->assertSame(0.9, $snapshot->cpi);
        $this->assertSame(HealthSignal::Amarillo, $snapshot->overall_signal);

        $this->project->refresh();
        $deliverables = $this->project->phases[ProjectPhase::SeguimientoControl->value]['deliverables'] ?? [];
        $found = false;
        foreach ($deliverables as $d) {
            if (($d['code'] ?? null) === 'SEG-EVM') {
                $found = (bool) ($d['completed'] ?? false);
            }
        }
        $this->assertTrue($found);
    }
}
