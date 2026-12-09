<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\User;
use App\Services\AuditService;
use App\Services\PhaseEngineService;
use App\Services\PortfolioService;
use DomainException;
use Illuminate\Http\Request;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

class PhaseEngineServiceTest extends TestCase
{
    use RefreshesMongoDatabase;

    private User $pmo;

    private User $manager;

    private Project $project;

    private PhaseEngineService $engine;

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

        $portfolio = new PortfolioService(new AuditService);
        $this->project = $portfolio->create([
            'code' => 'PRJ-ENG-1',
            'name' => 'Proyecto Motor',
            'sponsor_name' => 'Sponsor',
            'manager_id' => (string) $this->manager->getKey(),
        ], $this->pmo, Request::create('/admin/proyectos', 'POST'));

        $this->engine = new PhaseEngineService(new AuditService, $portfolio);
    }

    public function test_blocks_phase_transition_request_when_required_deliverables_are_pending(): void
    {
        $this->expectException(DomainException::class);

        $this->engine->requestTransition(
            $this->project,
            'Solicito pasar a planificación',
            $this->manager,
            Request::create('/proyectos', 'POST'),
        );
    }

    public function test_blocks_skipping_phases_even_when_deliverables_are_complete(): void
    {
        $this->completeCurrentRequiredDeliverables();

        $this->expectException(DomainException::class);

        $this->engine->requestTransition(
            $this->project,
            'Intento saltar a ejecución',
            $this->manager,
            Request::create('/proyectos', 'POST'),
            ProjectPhase::Ejecucion->value,
        );
    }

    public function test_completing_deliverables_allows_request_approval_rejection_and_reopen(): void
    {
        $request = Request::create('/proyectos', 'POST');
        $this->completeCurrentRequiredDeliverables();

        $requested = $this->engine->requestTransition($this->project, 'Listo para revisión PMO', $this->manager, $request);
        $this->assertNotNull($requested->phases['inicio']['pending_transition'] ?? null);

        $rejected = $this->engine->rejectTransition($requested, 'Falta firma del sponsor en el acta', $this->pmo, $request);
        $this->assertNull($rejected->phases['inicio']['pending_transition'] ?? null);
        $this->assertSame(ProjectPhase::Inicio, $rejected->current_phase);
        $this->assertSame('rejected', $rejected->phase_transitions[0]['action']);

        $requestedAgain = $this->engine->requestTransition($rejected, 'Acta firmada adjunta', $this->manager, $request);
        $approved = $this->engine->approveTransition($requestedAgain, 'Aprobado paso a Planificación', $this->pmo, $request);

        $this->assertSame(ProjectPhase::Planificacion, $approved->current_phase);
        $this->assertCount(2, $approved->phase_transitions ?? []);
        $this->assertSame('approved', $approved->phase_transitions[1]['action']);
        $this->assertSame('Líder PMO', $approved->phase_transitions[1]['decided_by_name']);
        $this->assertTrue(AuditLog::query()->where('action', 'project.phase_approved')->exists());

        $reopened = $this->engine->reopenPreviousPhase($approved, 'Se requiere ajustar interesados clave', $this->pmo, $request);
        $this->assertSame(ProjectPhase::Inicio, $reopened->current_phase);
        $this->assertSame('reopened', $reopened->phase_transitions[2]['action']);
        $this->assertTrue(AuditLog::query()->where('action', 'project.phase_reopened')->exists());
    }

    public function test_approving_closure_marks_project_closed(): void
    {
        $request = Request::create('/proyectos', 'POST');
        $this->project->current_phase = ProjectPhase::Cierre;
        $this->project->save();

        $this->completeCurrentRequiredDeliverables();
        $requested = $this->engine->requestTransition($this->project, 'Entregables aceptados', $this->manager, $request);
        $closed = $this->engine->approveTransition($requested, 'Cierre formal aprobado', $this->pmo, $request);

        $this->assertSame(ProjectPhase::Cierre, $closed->current_phase);
        $this->assertSame(ProjectStatus::Cerrado, $closed->status);
    }

    private function completeCurrentRequiredDeliverables(): void
    {
        $request = Request::create('/proyectos', 'PATCH');
        $phaseKey = $this->project->current_phase->value;
        $deliverables = $this->project->phases[$phaseKey]['deliverables'] ?? [];

        foreach ($deliverables as $item) {
            if ($item['required'] ?? false) {
                $this->project = $this->engine->toggleDeliverable(
                    $this->project,
                    (string) $item['code'],
                    true,
                    'Evidencia cargada',
                    $this->manager,
                    $request,
                );
            }
        }
    }
}
