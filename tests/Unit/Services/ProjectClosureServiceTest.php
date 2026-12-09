<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Enums\DeliverableAcceptanceStatus;
use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Models\ChangeRequest;
use App\Models\ExecutionDeliverable;
use App\Models\LessonLearned;
use App\Models\Project;
use App\Models\User;
use App\Services\AuditService;
use App\Services\PhaseEngineService;
use App\Services\PortfolioService;
use App\Services\ProjectClosureService;
use DomainException;
use Illuminate\Http\Request;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

class ProjectClosureServiceTest extends TestCase
{
    use RefreshesMongoDatabase;

    private User $pmo;

    private User $manager;

    private Project $project;

    private ProjectClosureService $closureService;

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
            'name' => 'Gerente Cierre',
            'email' => 'cie@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Administrador,
            'is_active' => true,
        ]);

        $audit = new AuditService;
        $portfolio = new PortfolioService($audit);
        $phaseEngine = new PhaseEngineService($audit, $portfolio);

        $this->project = $portfolio->create([
            'code' => 'PRJ-CIE',
            'name' => 'Proyecto Cierre',
            'sponsor_name' => 'Sponsor Cierre',
            'manager_id' => (string) $this->manager->getKey(),
        ], $this->pmo, Request::create('/admin/proyectos', 'POST'));
        $this->project->current_phase = ProjectPhase::Cierre;
        $this->project->save();

        $this->closureService = new ProjectClosureService($audit, $phaseEngine);
    }

    public function test_closure_is_blocked_when_deliverables_or_changes_are_pending(): void
    {
        $req = Request::create('/proyectos/cierre', 'POST');

        $deliverable = ExecutionDeliverable::create([
            'project_id' => (string) $this->project->getKey(),
            'code' => 'ENT-1',
            'title' => 'Manual usuario',
            'status' => DeliverableAcceptanceStatus::Presentado,
        ]);

        ChangeRequest::create([
            'project_id' => (string) $this->project->getKey(),
            'code' => 'SC-1',
            'title' => 'Cambio pendiente',
            'description' => 'Desc',
            'justification' => 'Just',
            'impact_scope' => 'Scope',
            'impact_schedule_days' => 2,
            'impact_cost' => 500,
            'status' => 'pendiente',
            'requested_by_id' => (string) $this->manager->getKey(),
            'requested_by_name' => $this->manager->name,
        ]);

        $readiness = $this->closureService->validateReadiness($this->project);
        $this->assertFalse($readiness['ready']);
        $this->assertSame(1, $readiness['pending_deliverables']);
        $this->assertSame(1, $readiness['pending_changes']);

        $this->closureService->saveFinalReport($this->project, [
            'executive_summary' => 'Resumen',
            'scope_comparison' => '100% entregado',
            'schedule_comparison' => 'En plazo',
            'cost_comparison' => 'Dentro de BAC',
            'quality_comparison' => 'Cobertura > 90%',
            'client_satisfaction_score' => 5,
            'lessons_consolidated' => 'Lecciones consolidadas',
        ], $this->manager, $req);

        $this->expectException(DomainException::class);
        $this->closureService->approveAndArchive($this->project, 'Sponsor Cierre', $this->pmo, $req);

        $deliverable->delete();
    }

    public function test_approving_closure_archives_project_and_exposes_organizational_lessons(): void
    {
        $req = Request::create('/proyectos/cierre', 'POST');

        ExecutionDeliverable::create([
            'project_id' => (string) $this->project->getKey(),
            'code' => 'ENT-1',
            'title' => 'Sistema completo',
            'status' => DeliverableAcceptanceStatus::Aceptado,
        ]);

        LessonLearned::create([
            'project_id' => (string) $this->project->getKey(),
            'phase' => ProjectPhase::Cierre->value,
            'category' => 'Entrega',
            'situation' => 'Despliegue final',
            'lesson' => 'Automatizar smoke tests post-deploy',
            'recommendation' => 'Usar checklist reproducible',
            'author_name' => $this->manager->name,
            'recorded_by_id' => (string) $this->manager->getKey(),
        ]);

        $this->closureService->saveFinalReport($this->project, [
            'executive_summary' => 'Entrega exitosa a producción.',
            'scope_comparison' => '100% EDT completada.',
            'schedule_comparison' => '-2 días respecto a línea base.',
            'cost_comparison' => '5% bajo presupuesto BAC.',
            'quality_comparison' => '0 defectos críticos.',
            'client_satisfaction_score' => 5,
            'lessons_consolidated' => 'Smoke tests automatizados recomendados.',
        ], $this->manager, $req);

        $closure = $this->closureService->approveAndArchive($this->project, 'Sponsor Cierre', $this->pmo, $req);

        $this->assertSame('cerrado', $closure->status);
        $this->assertSame(ProjectStatus::Cerrado, $this->project->fresh()?->status);
        $this->assertCount(1, $this->closureService->organizationalLessons());

        $this->expectException(DomainException::class);
        $this->closureService->saveFinalReport($this->project->fresh() ?? $this->project, [
            'executive_summary' => 'Edición tardía',
            'scope_comparison' => '-',
            'schedule_comparison' => '-',
            'cost_comparison' => '-',
            'quality_comparison' => '-',
            'client_satisfaction_score' => 4,
            'lessons_consolidated' => '-',
        ], $this->manager, $req);
    }
}
