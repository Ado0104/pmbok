<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\DeliverableAcceptanceStatus;
use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Models\ExecutionDeliverable;
use App\Models\LessonLearned;
use App\Models\Project;
use App\Models\User;
use App\Services\AuditService;
use App\Services\PortfolioService;
use Illuminate\Http\Request;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

class ProjectClosureWorkflowTest extends TestCase
{
    use RefreshesMongoDatabase;

    private User $pmo;

    private User $managerA;

    private User $managerB;

    private Project $project;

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

        $this->managerA = User::create([
            'name' => 'Gerente A',
            'email' => 'ga@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Administrador,
            'is_active' => true,
        ]);

        $this->managerB = User::create([
            'name' => 'Gerente B',
            'email' => 'gb@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Administrador,
            'is_active' => true,
        ]);

        $portfolio = new PortfolioService(new AuditService);
        $this->project = $portfolio->create([
            'code' => 'PRJ-CIE-F',
            'name' => 'Proyecto Cierre Feature',
            'sponsor_name' => 'Sponsor Cierre',
            'manager_id' => (string) $this->managerA->getKey(),
        ], $this->pmo, Request::create('/admin/proyectos', 'POST'));
        $this->project->current_phase = ProjectPhase::Cierre;
        $this->project->save();
    }

    public function test_closure_workflow_archives_project_and_exposes_lessons(): void
    {
        $this->actingAs($this->managerB)
            ->get("/proyectos/{$this->project->getKey()}/cierre")
            ->assertStatus(403);

        ExecutionDeliverable::create([
            'project_id' => (string) $this->project->getKey(),
            'code' => 'ENT-1',
            'title' => 'Portal web',
            'status' => DeliverableAcceptanceStatus::Aceptado,
        ]);

        LessonLearned::create([
            'project_id' => (string) $this->project->getKey(),
            'phase' => ProjectPhase::Cierre->value,
            'category' => 'Operación',
            'situation' => 'Puesta en producción',
            'lesson' => 'Ejecutar checklist previo de índices MongoDB',
            'recommendation' => 'Incluir en script de arranque',
            'author_name' => $this->managerA->name,
            'recorded_by_id' => (string) $this->managerA->getKey(),
        ]);

        $this->actingAs($this->managerA)
            ->put("/proyectos/{$this->project->getKey()}/cierre", [
                'executive_summary' => 'Cierre exitoso del sistema.',
                'scope_comparison' => '100% del alcance entregado.',
                'schedule_comparison' => 'Cumplido dentro del hito final.',
                'cost_comparison' => 'Dentro del presupuesto aprobado.',
                'quality_comparison' => 'Cobertura > 90% y WCAG AA.',
                'client_satisfaction_score' => 5,
                'lessons_consolidated' => 'Checklist de índices MongoDB automatizado.',
            ])
            ->assertRedirect("/proyectos/{$this->project->getKey()}/cierre");

        $this->actingAs($this->managerA)
            ->post("/proyectos/{$this->project->getKey()}/cierre/aprobar", [
                'formal_acceptance_by' => 'Sponsor Cierre',
            ])
            ->assertStatus(403);

        $this->actingAs($this->pmo)
            ->post("/proyectos/{$this->project->getKey()}/cierre/aprobar", [
                'formal_acceptance_by' => 'Sponsor Cierre',
            ])
            ->assertRedirect("/proyectos/{$this->project->getKey()}/cierre");

        $this->assertSame(ProjectStatus::Cerrado, $this->project->fresh()?->status);

        $this->actingAs($this->managerA)
            ->get("/proyectos/{$this->project->getKey()}/cierre")
            ->assertStatus(200)
            ->assertSee('Proyecto cerrado y archivado');

        $this->actingAs($this->managerB)
            ->get('/lecciones-aprendidas')
            ->assertStatus(200)
            ->assertSee('Ejecutar checklist previo de índices MongoDB');
    }
}
