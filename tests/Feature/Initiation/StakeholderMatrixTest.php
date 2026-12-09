<?php

declare(strict_types=1);

namespace Tests\Feature\Initiation;

use App\Enums\PowerInterestLevel;
use App\Enums\ProjectPhase;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\Stakeholder;
use App\Models\User;
use App\Services\AuditService;
use App\Services\PortfolioService;
use Illuminate\Http\Request;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

class StakeholderMatrixTest extends TestCase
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
            'code' => 'PRJ-MTX',
            'name' => 'Sistema Matriz',
            'sponsor_name' => 'Vicerrectorado',
            'manager_id' => (string) $this->managerA->getKey(),
        ], $this->pmo, Request::create('/admin/proyectos', 'POST'));
    }

    public function test_full_initiation_flow_completes_all_required_deliverables_and_enables_planning(): void
    {
        // 1. Elaborar acta y aprobar sponsor
        $this->actingAs($this->managerA)->put("/proyectos/{$this->project->getKey()}/inicio/acta", [
            'objective' => 'Objetivo del sistema',
            'business_justification' => 'Valor institucional',
            'high_level_scope' => 'Módulo web',
            'preliminary_budget' => '20000',
            'preliminary_start_date' => '2026-12-10',
            'preliminary_end_date' => '2027-03-31',
            'sponsor_name' => 'Vicerrectorado',
        ])->assertRedirect();

        $this->actingAs($this->managerA)->post("/proyectos/{$this->project->getKey()}/inicio/acta/aprobar", [
            'approved_by_sponsor_name' => 'Vicerrectorado',
            'approved_at' => '2026-12-08',
            'approval_comment' => 'Conformidad otorgada',
        ])->assertRedirect();

        // 2. Registrar interesado en la matriz
        $this->actingAs($this->managerA)
            ->get("/proyectos/{$this->project->getKey()}/inicio/interesados")
            ->assertStatus(200)
            ->assertSee('Matriz de Poder e Interés');

        $this->actingAs($this->managerA)->post("/proyectos/{$this->project->getKey()}/inicio/interesados", [
            'name' => 'Decano TI',
            'role' => 'Sponsor clave',
            'organization' => 'UTPL',
            'power_level' => PowerInterestLevel::Alto->value,
            'interest_level' => PowerInterestLevel::Alto->value,
            'engagement_strategy' => 'Reuniones semanales',
            'contact_info' => 'decano@utpl.edu.ec',
        ])->assertRedirect("/proyectos/{$this->project->getKey()}/inicio/interesados");

        $stakeholder = Stakeholder::query()->where('project_id', (string) $this->project->getKey())->first();
        $this->assertNotNull($stakeholder);

        $this->actingAs($this->managerA)
            ->get("/proyectos/{$this->project->getKey()}/inicio/interesados")
            ->assertStatus(200)
            ->assertSee('Decano TI')
            ->assertSee('Gestionar de cerca');

        // Editar interesado
        $this->actingAs($this->managerA)->put("/proyectos/{$this->project->getKey()}/inicio/interesados/{$stakeholder->getKey()}", [
            'name' => 'Decano TI Actualizado',
            'role' => 'Sponsor clave',
            'organization' => 'UTPL',
            'power_level' => PowerInterestLevel::Alto->value,
            'interest_level' => PowerInterestLevel::Bajo->value,
            'engagement_strategy' => 'Resumen mensual',
            'contact_info' => 'decano@utpl.edu.ec',
        ])->assertRedirect();

        // 3. Con acta aprobada + interesado, el gerente puede solicitar paso a Planificación
        $this->actingAs($this->managerA)
            ->post("/proyectos/{$this->project->getKey()}/fase/solicitar", [
                'comment' => 'Inicio completo: acta aprobada e interesados registrados.',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->actingAs($this->pmo)
            ->post("/proyectos/{$this->project->getKey()}/fase/aprobar", [
                'comment' => 'Inicio aprobado hacia Planificación.',
            ])
            ->assertRedirect();

        $this->project->refresh();
        $this->assertSame(ProjectPhase::Planificacion, $this->project->current_phase);
    }

    public function test_stakeholder_isolation_and_delete_syncs_deliverable(): void
    {
        $this->actingAs($this->managerA)->post("/proyectos/{$this->project->getKey()}/inicio/interesados", [
            'name' => 'Usuario Piloto',
            'role' => 'Validador',
            'power_level' => PowerInterestLevel::Bajo->value,
            'interest_level' => PowerInterestLevel::Alto->value,
            'engagement_strategy' => 'Demos quincenales',
        ])->assertRedirect();

        $stakeholder = Stakeholder::query()->firstOrFail();

        $this->actingAs($this->managerB)
            ->get("/proyectos/{$this->project->getKey()}/inicio/interesados")
            ->assertForbidden();

        $this->actingAs($this->managerB)
            ->delete("/proyectos/{$this->project->getKey()}/inicio/interesados/{$stakeholder->getKey()}")
            ->assertForbidden();

        $this->actingAs($this->pmo)
            ->get("/proyectos/{$this->project->getKey()}/inicio/interesados")
            ->assertStatus(200)
            ->assertSee('Usuario Piloto')
            ->assertSee('Solo lectura');

        $this->actingAs($this->managerA)
            ->delete("/proyectos/{$this->project->getKey()}/inicio/interesados/{$stakeholder->getKey()}")
            ->assertRedirect();

        $this->assertSame(0, Stakeholder::query()->where('project_id', (string) $this->project->getKey())->count());
    }
}
