<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Enums\CharterStatus;
use App\Enums\HealthSignal;
use App\Enums\PowerInterestLevel;
use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Models\ProjectCharter;
use App\Models\Stakeholder;
use App\Models\User;
use App\Services\AuditService;
use App\Services\CmiService;
use App\Services\PhaseEngineService;
use App\Services\PortfolioService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

class CmiServiceTest extends TestCase
{
    use RefreshesMongoDatabase;

    private User $pmo;

    private User $managerA;

    private User $managerB;

    private PortfolioService $portfolio;

    private CmiService $cmi;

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
            'name' => 'Gerente Alpha',
            'email' => 'a@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Administrador,
            'is_active' => true,
        ]);

        $this->managerB = User::create([
            'name' => 'Gerente Beta',
            'email' => 'b@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Administrador,
            'is_active' => true,
        ]);

        $audit = new AuditService;
        $this->portfolio = new PortfolioService($audit);
        $this->cmi = new CmiService(new PhaseEngineService($audit, $this->portfolio));
    }

    public function test_project_summary_calculates_green_yellow_and_red_thresholds(): void
    {
        $now = CarbonImmutable::parse('2026-12-08T12:00:00Z');
        $req = Request::create('/admin/proyectos', 'POST');

        // 1. Verde: reciente (5 días)
        $green = $this->portfolio->create([
            'code' => 'PRJ-VERDE',
            'name' => 'Proyecto Saludable',
            'sponsor_name' => 'Sponsor',
            'manager_id' => (string) $this->managerA->getKey(),
            'budget_preliminary' => 20000,
        ], $this->pmo, $req);
        $green->created_at = $now->subDays(5);
        $green->save();

        ProjectCharter::create([
            'project_id' => (string) $green->getKey(),
            'objective' => 'Obj',
            'business_justification' => 'Just',
            'high_level_scope' => 'Scope',
            'preliminary_budget' => 20000,
            'preliminary_start_date' => '2026-12-01',
            'preliminary_end_date' => '2027-04-01',
            'sponsor_name' => 'Sponsor',
            'status' => CharterStatus::Aprobada,
        ]);
        Stakeholder::create([
            'project_id' => (string) $green->getKey(),
            'name' => 'Interesado 1',
            'role' => 'Sponsor',
            'power_level' => PowerInterestLevel::Alto,
            'interest_level' => PowerInterestLevel::Alto,
            'engagement_strategy' => 'Seguimiento',
        ]);

        // 2. Amarillo: 20 días en Planificación con entregables pendientes
        $yellow = $this->portfolio->create([
            'code' => 'PRJ-AMARILLO',
            'name' => 'Proyecto En Alerta',
            'sponsor_name' => 'Sponsor',
            'manager_id' => (string) $this->managerA->getKey(),
            'budget_preliminary' => 30000,
        ], $this->pmo, $req);
        $yellow->current_phase = ProjectPhase::Planificacion;
        $yellow->phase_transitions = [[
            'from_phase' => ProjectPhase::Inicio->value,
            'to_phase' => ProjectPhase::Planificacion->value,
            'action' => 'approved',
            'decided_by_id' => (string) $this->pmo->getKey(),
            'decided_by_name' => 'Líder PMO',
            'decided_at' => $now->subDays(20)->toIso8601String(),
            'comment' => 'Paso a planificación',
        ]];
        $yellow->save();

        // 3. Rojo: en pausa o > 30 días con pendientes
        $red = $this->portfolio->create([
            'code' => 'PRJ-ROJO',
            'name' => 'Proyecto Crítico',
            'sponsor_name' => 'Sponsor',
            'manager_id' => (string) $this->managerB->getKey(),
            'budget_preliminary' => 50000,
        ], $this->pmo, $req);
        $red->status = ProjectStatus::EnPausa;
        $red->created_at = $now->subDays(35);
        $red->save();

        // 4. Cerrado siempre en verde
        $closed = $this->portfolio->create([
            'code' => 'PRJ-CERRADO',
            'name' => 'Proyecto Cerrado',
            'sponsor_name' => 'Sponsor',
            'manager_id' => (string) $this->managerB->getKey(),
            'budget_preliminary' => 10000,
        ], $this->pmo, $req);
        $closed->current_phase = ProjectPhase::Cierre;
        $closed->status = ProjectStatus::Cerrado;
        $closed->save();

        $greenSummary = $this->cmi->projectSummary($green, $now);
        $this->assertSame(HealthSignal::Verde, $greenSummary['signal']);
        $this->assertSame(5, $greenSummary['days_in_phase']);
        $this->assertSame(3, $greenSummary['deliverables']['required_total']);
        $this->assertSame(0, $greenSummary['deliverables']['required_completed']);

        $yellowSummary = $this->cmi->projectSummary($yellow, $now);
        $this->assertSame(HealthSignal::Amarillo, $yellowSummary['signal']);
        $this->assertSame(20, $yellowSummary['days_in_phase']);

        $redSummary = $this->cmi->projectSummary($red, $now);
        $this->assertSame(HealthSignal::Rojo, $redSummary['signal']);
        $this->assertSame(35, $redSummary['days_in_phase']);

        $closedSummary = $this->cmi->projectSummary($closed, $now);
        $this->assertSame(HealthSignal::Verde, $closedSummary['signal']);

        $portfolioSummary = $this->cmi->portfolioSummary($now);
        $this->assertSame(4, $portfolioSummary['totals']['total_projects']);
        $this->assertSame(110000.0, $portfolioSummary['totals']['total_budget_preliminary']);
        $this->assertSame(2, $portfolioSummary['totals']['alerts_count']);
        $this->assertSame(2, $portfolioSummary['by_signal']['verde']);
        $this->assertSame(1, $portfolioSummary['by_signal']['amarillo']);
        $this->assertSame(1, $portfolioSummary['by_signal']['rojo']);
        $this->assertSame(2, $portfolioSummary['by_phase']['inicio']);
        $this->assertSame(1, $portfolioSummary['by_phase']['planificacion']);
        $this->assertSame(1, $portfolioSummary['by_phase']['cierre']);
        $this->assertSame('PRJ-ROJO', $portfolioSummary['alerts'][0]['project']->code);
        $this->assertSame('PRJ-AMARILLO', $portfolioSummary['alerts'][1]['project']->code);
        $this->assertCount(2, $portfolioSummary['by_manager']);
    }
}
