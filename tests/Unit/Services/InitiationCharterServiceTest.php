<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Enums\CharterStatus;
use App\Enums\ProjectPhase;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\User;
use App\Services\AuditService;
use App\Services\InitiationCharterService;
use App\Services\PhaseEngineService;
use App\Services\PortfolioService;
use DomainException;
use Illuminate\Http\Request;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

class InitiationCharterServiceTest extends TestCase
{
    use RefreshesMongoDatabase;

    private User $pmo;

    private User $manager;

    private Project $project;

    private InitiationCharterService $service;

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
            'code' => 'PRJ-CHR-1',
            'name' => 'Sistema Acta',
            'sponsor_name' => 'Sponsor Inicial',
            'manager_id' => (string) $this->manager->getKey(),
        ], $this->pmo, Request::create('/admin/proyectos', 'POST'));

        $this->service = new InitiationCharterService($audit, new PhaseEngineService($audit, $portfolio));
    }

    public function test_saving_and_approving_charter_syncs_deliverables_and_audits_changes(): void
    {
        $request = Request::create('/proyectos/inicio/acta', 'PUT');

        $charter = $this->service->save($this->project, [
            'objective' => 'Implementar sistema web',
            'business_justification' => 'Mejorar eficiencia operativa',
            'high_level_scope' => 'Módulos web de inicio y control',
            'preliminary_budget' => 35000,
            'preliminary_start_date' => '2026-12-10',
            'preliminary_end_date' => '2027-05-30',
            'sponsor_name' => 'Dra. Elena Ruiz',
            'assumptions' => 'Disponibilidad de equipo',
            'constraints' => 'Plazo máximo 6 meses',
        ], $this->manager, $request);

        $this->project->refresh();
        $this->assertSame(CharterStatus::Borrador, $charter->status);
        $this->assertTrue($this->isDeliverableCompleted('INI-ACTA'));
        $this->assertFalse($this->isDeliverableCompleted('INI-SPONSOR'));
        $this->assertTrue(AuditLog::query()->where('action', 'charter.created')->exists());

        $approved = $this->service->approveBySponsor($this->project, [
            'approved_by_sponsor_name' => 'Dra. Elena Ruiz',
            'approved_at' => '2026-12-08',
            'approval_comment' => 'Aprobado conforme al alcance preliminar.',
        ], $this->manager, $request);

        $this->project->refresh();
        $this->assertSame(CharterStatus::Aprobada, $approved->status);
        $this->assertTrue($this->isDeliverableCompleted('INI-SPONSOR'));
        $this->assertTrue(AuditLog::query()->where('action', 'charter.sponsor_approved')->exists());

        // Editar el acta aprobada revoca la aprobación y marca INI-SPONSOR pendiente
        $edited = $this->service->save($this->project, [
            'objective' => 'Implementar sistema web v2',
            'business_justification' => 'Mejorar eficiencia operativa',
            'high_level_scope' => 'Módulos web y API',
            'preliminary_budget' => 38000,
            'preliminary_start_date' => '2026-12-10',
            'preliminary_end_date' => '2027-06-15',
            'sponsor_name' => 'Dra. Elena Ruiz',
            'assumptions' => 'Disponibilidad de equipo',
            'constraints' => 'Plazo máximo 6 meses',
        ], $this->manager, $request);

        $this->project->refresh();
        $this->assertSame(CharterStatus::Borrador, $edited->status);
        $this->assertFalse($this->isDeliverableCompleted('INI-SPONSOR'));
        $this->assertTrue(AuditLog::query()->where('action', 'charter.updated')->exists());
    }

    public function test_cannot_approve_sponsor_without_charter_or_edit_outside_inicio(): void
    {
        $request = Request::create('/proyectos/inicio/acta/aprobar', 'POST');

        try {
            $this->service->approveBySponsor($this->project, [
                'approved_by_sponsor_name' => 'Sponsor',
                'approved_at' => '2026-12-08',
                'approval_comment' => 'Ok',
            ], $this->manager, $request);
            $this->fail('Se esperaba DomainException al aprobar sin acta.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('acta', mb_strtolower($e->getMessage()));
        }

        $this->project->current_phase = ProjectPhase::Planificacion;
        $this->project->save();

        $this->expectException(DomainException::class);
        $this->service->save($this->project, [
            'objective' => 'Objetivo',
            'business_justification' => 'Justificación',
            'high_level_scope' => 'Alcance',
            'preliminary_budget' => 10000,
            'preliminary_start_date' => '2026-12-10',
            'preliminary_end_date' => '2027-01-10',
            'sponsor_name' => 'Sponsor',
        ], $this->manager, $request);
    }

    private function isDeliverableCompleted(string $code): bool
    {
        foreach ($this->project->phases['inicio']['deliverables'] ?? [] as $item) {
            if (($item['code'] ?? '') === $code) {
                return (bool) ($item['completed'] ?? false);
            }
        }

        return false;
    }
}
