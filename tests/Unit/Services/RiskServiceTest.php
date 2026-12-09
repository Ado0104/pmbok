<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Enums\ProjectPhase;
use App\Enums\RiskStatus;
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

class RiskServiceTest extends TestCase
{
    use RefreshesMongoDatabase;

    private User $pmo;

    private User $manager;

    private Project $project;

    private RiskService $riskService;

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
            'name' => 'Gerente Riesgos',
            'email' => 'r@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Administrador,
            'is_active' => true,
        ]);

        $audit = new AuditService;
        $portfolio = new PortfolioService($audit);
        $phaseEngine = new PhaseEngineService($audit, $portfolio);

        $this->project = $portfolio->create([
            'code' => 'PRJ-RSK-1',
            'name' => 'Proyecto Riesgos',
            'sponsor_name' => 'Sponsor Riesgos',
            'manager_id' => (string) $this->manager->getKey(),
        ], $this->pmo, Request::create('/admin/proyectos', 'POST'));
        $this->project->current_phase = ProjectPhase::Planificacion;
        $this->project->save();

        $this->riskService = new RiskService($audit, new PlanningService($audit, $phaseEngine));
    }

    public function test_create_update_and_delete_risk_computes_severity_and_audits(): void
    {
        $request = Request::create('/proyectos/riesgos', 'POST');

        $risk = $this->riskService->create($this->project, [
            'code' => 'rsk-01',
            'title' => 'Retraso en proveedor externo',
            'category' => 'Cronograma',
            'probability' => 4,
            'impact' => 5,
            'response_strategy' => 'Cláusula de contingencia',
            'owner_name' => 'Gerente Riesgos',
            'triggers' => 'Desvío mayor a 5 días',
        ], $this->manager, $request);

        $this->assertSame('RSK-01', $risk->code);
        $this->assertSame(20, $risk->severity);
        $this->assertSame('Crítico', $risk->severityBand());

        $updated = $this->riskService->update($this->project, $risk, [
            'code' => 'RSK-01',
            'title' => 'Retraso proveedor mitigado',
            'category' => 'Cronograma',
            'probability' => 2,
            'impact' => 3,
            'response_strategy' => 'Seguimiento semanal',
            'owner_name' => 'Gerente Riesgos',
            'status' => RiskStatus::Mitigado->value,
        ], $this->manager, $request);

        $this->assertSame(6, $updated->severity);
        $this->assertSame(RiskStatus::Mitigado, $updated->status);

        $this->riskService->delete($this->project, $updated, $this->manager, $request);
        $this->assertCount(0, $this->riskService->listForProject($this->project));
        $this->assertSame(1, AuditLog::query()->where('action', 'risk.deleted')->count());
    }

    public function test_duplicate_risk_code_is_rejected(): void
    {
        $request = Request::create('/proyectos/riesgos', 'POST');

        $this->riskService->create($this->project, [
            'code' => 'RSK-01',
            'title' => 'Riesgo 1',
            'category' => 'Técnico',
            'probability' => 3,
            'impact' => 3,
            'response_strategy' => 'Prototipo',
            'owner_name' => 'Gerente Riesgos',
        ], $this->manager, $request);

        $this->expectException(DomainException::class);

        $this->riskService->create($this->project, [
            'code' => 'RSK-01',
            'title' => 'Duplicado',
            'category' => 'Técnico',
            'probability' => 2,
            'impact' => 2,
            'response_strategy' => 'Aceptar',
            'owner_name' => 'Gerente Riesgos',
        ], $this->manager, $request);
    }
}
