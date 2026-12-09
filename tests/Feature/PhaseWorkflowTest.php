<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ProjectPhase;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\User;
use App\Services\AuditService;
use App\Services\PortfolioService;
use Illuminate\Http\Request;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

class PhaseWorkflowTest extends TestCase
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
            'name' => 'Líder PMO',
            'email' => 'pmo@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Superadmin,
            'is_active' => true,
        ]);

        $this->managerA = User::create([
            'name' => 'Gerente A',
            'email' => 'a@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Administrador,
            'is_active' => true,
        ]);

        $this->managerB = User::create([
            'name' => 'Gerente B',
            'email' => 'b@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Administrador,
            'is_active' => true,
        ]);

        $portfolio = new PortfolioService(new AuditService);
        $this->project = $portfolio->create([
            'code' => 'PRJ-FLOW',
            'name' => 'Sistema Flujo',
            'sponsor_name' => 'Sponsor',
            'manager_id' => (string) $this->managerA->getKey(),
        ], $this->pmo, Request::create('/admin/proyectos', 'POST'));
    }

    public function test_manager_can_complete_deliverables_and_request_phase_for_superadmin_approval(): void
    {
        // Intento sin entregables completos debe retornar error de validación/sesión
        $this->actingAs($this->managerA)
            ->post("/proyectos/{$this->project->getKey()}/fase/solicitar", [
                'comment' => 'Solicito avanzar',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('phase');

        // Completar todos los obligatorios de Inicio
        foreach ($this->project->phases['inicio']['deliverables'] as $item) {
            $this->actingAs($this->managerA)
                ->patch("/proyectos/{$this->project->getKey()}/entregables/{$item['code']}", [
                    'completed' => '1',
                    'evidence_note' => 'Documento validado',
                ])
                ->assertRedirect();
        }

        // Gerente B no puede mutar entregables ni solicitar paso del proyecto de Gerente A
        $this->actingAs($this->managerB)
            ->patch("/proyectos/{$this->project->getKey()}/entregables/INI-ACTA", ['completed' => '1'])
            ->assertForbidden();

        $this->actingAs($this->managerB)
            ->post("/proyectos/{$this->project->getKey()}/fase/solicitar", ['comment' => 'Intruso'])
            ->assertForbidden();

        // Gerente A solicita paso
        $this->actingAs($this->managerA)
            ->post("/proyectos/{$this->project->getKey()}/fase/solicitar", [
                'comment' => 'Fase de Inicio completa',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        // Gerente A no puede autoaprobarse
        $this->actingAs($this->managerA)
            ->post("/proyectos/{$this->project->getKey()}/fase/aprobar", ['comment' => 'Auto'])
            ->assertForbidden();

        // Superadmin aprueba paso a Planificación
        $this->actingAs($this->pmo)
            ->post("/proyectos/{$this->project->getKey()}/fase/aprobar", [
                'comment' => 'Aprobado por PMO',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->project->refresh();
        $this->assertSame(ProjectPhase::Planificacion, $this->project->current_phase);

        // Superadmin puede reabrir fase anterior con motivo
        $this->actingAs($this->pmo)
            ->post("/proyectos/{$this->project->getKey()}/fase/reabrir", [
                'comment' => 'Ajustar acta',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->project->refresh();
        $this->assertSame(ProjectPhase::Inicio, $this->project->current_phase);

        // La vista guiada muestra las 5 fases, requisitos pendientes e historial
        $this->actingAs($this->managerA)
            ->get("/proyectos/{$this->project->getKey()}")
            ->assertStatus(200)
            ->assertSee('Progreso del ciclo de vida')
            ->assertSee('Historial de aprobaciones y transiciones')
            ->assertSee('Aprobado por PMO')
            ->assertSee('Ajustar acta');
    }
}
