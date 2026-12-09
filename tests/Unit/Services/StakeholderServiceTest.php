<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Enums\PowerInterestLevel;
use App\Enums\ProjectPhase;
use App\Enums\StakeholderQuadrant;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\Stakeholder;
use App\Models\User;
use App\Services\AuditService;
use App\Services\PhaseEngineService;
use App\Services\PortfolioService;
use App\Services\StakeholderService;
use DomainException;
use Illuminate\Http\Request;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

class StakeholderServiceTest extends TestCase
{
    use RefreshesMongoDatabase;

    private User $pmo;

    private User $manager;

    private Project $project;

    private StakeholderService $service;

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
            'name' => 'Gerente Alpha',
            'email' => 'g1@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Administrador,
            'is_active' => true,
        ]);

        $audit = new AuditService;
        $portfolio = new PortfolioService($audit);
        $this->project = $portfolio->create([
            'code' => 'PRJ-STK-1',
            'name' => 'Proyecto Interesados',
            'sponsor_name' => 'Sponsor',
            'manager_id' => (string) $this->manager->getKey(),
        ], $this->pmo, Request::create('/admin/proyectos', 'POST'));

        $this->service = new StakeholderService($audit, new PhaseEngineService($audit, $portfolio));
    }

    public function test_crud_stakeholders_updates_matrix_syncs_deliverable_and_audits(): void
    {
        $request = Request::create('/proyectos/inicio/interesados', 'POST');

        $s1 = $this->service->create($this->project, [
            'name' => 'Rectorado',
            'role' => 'Patrocinador',
            'organization' => 'UTPL',
            'power_level' => PowerInterestLevel::Alto->value,
            'interest_level' => PowerInterestLevel::Alto->value,
            'engagement_strategy' => 'Reuniones ejecutivas mensuales',
            'contact_info' => 'rectorado@utpl.edu.ec',
        ], $this->manager, $request);

        $s2 = $this->service->create($this->project, [
            'name' => 'Mesa de Ayuda',
            'role' => 'Soporte operativo',
            'organization' => 'TI',
            'power_level' => PowerInterestLevel::Bajo->value,
            'interest_level' => PowerInterestLevel::Alto->value,
            'engagement_strategy' => 'Boletín quincenal',
            'contact_info' => 'soporte@utpl.edu.ec',
        ], $this->manager, $request);

        $this->project->refresh();
        $this->assertTrue($this->isInteresadosCompleted());

        $matrix = $this->service->matrixForProject($this->project);
        $this->assertCount(1, $matrix[StakeholderQuadrant::GestionarCerca->value]);
        $this->assertCount(1, $matrix[StakeholderQuadrant::MantenerInformado->value]);
        $this->assertCount(0, $matrix[StakeholderQuadrant::MantenerSatisfecho->value]);
        $this->assertCount(0, $matrix[StakeholderQuadrant::Monitorear->value]);

        $updated = $this->service->update($this->project, $s2, [
            'name' => 'Mesa de Ayuda TI',
            'role' => 'Soporte Nivel 2',
            'organization' => 'TI',
            'power_level' => PowerInterestLevel::Alto->value,
            'interest_level' => PowerInterestLevel::Bajo->value,
            'engagement_strategy' => 'Alineación por hitos',
            'contact_info' => 'soporte@utpl.edu.ec',
        ], $this->manager, $request);

        $this->assertSame(StakeholderQuadrant::MantenerSatisfecho, $updated->quadrant());
        $this->assertTrue(AuditLog::query()->where('action', 'stakeholder.updated')->exists());

        $this->service->delete($this->project, $s1, $this->manager, $request);
        $this->project->refresh();
        $this->assertTrue($this->isInteresadosCompleted());

        // Al eliminar el último interesado, INI-INTERESADOS vuelve a pendiente
        $this->service->delete($this->project, $updated, $this->manager, $request);
        $this->project->refresh();
        $this->assertFalse($this->isInteresadosCompleted());
        $this->assertTrue(AuditLog::query()->where('action', 'stakeholder.deleted')->exists());
    }

    public function test_blocks_updating_stakeholder_from_another_project(): void
    {
        $foreignStakeholder = Stakeholder::create([
            'project_id' => 'otro-proyecto-id',
            'name' => 'Externo',
            'role' => 'Usuario',
            'power_level' => PowerInterestLevel::Bajo,
            'interest_level' => PowerInterestLevel::Bajo,
            'engagement_strategy' => 'Ninguna',
        ]);

        $this->expectException(DomainException::class);
        $this->service->update($this->project, $foreignStakeholder, [
            'name' => 'Intento cruzado',
            'role' => 'Usuario',
            'power_level' => PowerInterestLevel::Bajo->value,
            'interest_level' => PowerInterestLevel::Bajo->value,
            'engagement_strategy' => 'Ninguna',
        ], $this->manager, Request::create('/proyectos/inicio/interesados', 'PUT'));
    }

    public function test_blocks_creating_stakeholder_outside_initiation_phase(): void
    {
        $this->project->current_phase = ProjectPhase::Ejecucion;
        $this->project->save();

        $this->expectException(DomainException::class);
        $this->service->create($this->project, [
            'name' => 'Tardío',
            'role' => 'Cliente',
            'power_level' => PowerInterestLevel::Alto->value,
            'interest_level' => PowerInterestLevel::Alto->value,
            'engagement_strategy' => 'Reuniones',
        ], $this->manager, Request::create('/proyectos/inicio/interesados', 'POST'));
    }

    private function isInteresadosCompleted(): bool
    {
        foreach ($this->project->phases['inicio']['deliverables'] ?? [] as $item) {
            if (($item['code'] ?? '') === 'INI-INTERESADOS') {
                return (bool) ($item['completed'] ?? false);
            }
        }

        return false;
    }
}
