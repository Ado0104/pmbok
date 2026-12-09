<?php

declare(strict_types=1);

namespace Tests\Feature\Initiation;

use App\Enums\CharterStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\ProjectCharter;
use App\Models\User;
use App\Services\AuditService;
use App\Services\PortfolioService;
use Illuminate\Http\Request;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

class ProjectCharterTest extends TestCase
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
            'code' => 'PRJ-ACTA',
            'name' => 'Portal de Prácticas',
            'sponsor_name' => 'Decanato',
            'manager_id' => (string) $this->managerA->getKey(),
        ], $this->pmo, Request::create('/admin/proyectos', 'POST'));
    }

    public function test_assigned_manager_can_save_and_record_sponsor_approval_of_charter(): void
    {
        $this->actingAs($this->managerA)
            ->get("/proyectos/{$this->project->getKey()}/inicio/acta")
            ->assertStatus(200)
            ->assertSee('Acta de Constitución');

        $this->actingAs($this->managerA)
            ->put("/proyectos/{$this->project->getKey()}/inicio/acta", [
                'objective' => 'Automatizar asignación de prácticas preprofesionales.',
                'business_justification' => 'Reduce un 40% los tiempos administrativos.',
                'high_level_scope' => 'Portal web para estudiantes, tutores y empresas.',
                'preliminary_budget' => '28000',
                'preliminary_start_date' => '2026-12-15',
                'preliminary_end_date' => '2027-05-15',
                'sponsor_name' => 'Dra. Sofía Vera',
                'assumptions' => 'Convenios vigentes.',
                'constraints' => 'Cumplimiento LOPDP.',
            ])
            ->assertRedirect("/proyectos/{$this->project->getKey()}/inicio/acta")
            ->assertSessionHas('status');

        $charter = ProjectCharter::query()->where('project_id', (string) $this->project->getKey())->first();
        $this->assertNotNull($charter);
        $this->assertSame(CharterStatus::Borrador, $charter->status);

        $this->actingAs($this->managerA)
            ->post("/proyectos/{$this->project->getKey()}/inicio/acta/aprobar", [
                'approved_by_sponsor_name' => 'Dra. Sofía Vera',
                'approved_at' => '2026-12-08',
                'approval_comment' => 'Aprobado inicio formal del proyecto.',
            ])
            ->assertRedirect("/proyectos/{$this->project->getKey()}/inicio/acta")
            ->assertSessionHas('status');

        $charter->refresh();
        $this->assertSame(CharterStatus::Aprobada, $charter->status);
        $this->assertTrue(AuditLog::query()->where('action', 'charter.sponsor_approved')->exists());
    }

    public function test_foreign_manager_gets_403_and_superadmin_has_read_only_access(): void
    {
        $this->actingAs($this->managerB)
            ->get("/proyectos/{$this->project->getKey()}/inicio/acta")
            ->assertForbidden();

        $this->actingAs($this->managerB)
            ->put("/proyectos/{$this->project->getKey()}/inicio/acta", [
                'objective' => 'Intruso',
            ])
            ->assertForbidden();

        $this->actingAs($this->managerB)
            ->post("/proyectos/{$this->project->getKey()}/inicio/acta/aprobar", [
                'approved_by_sponsor_name' => 'Intruso',
            ])
            ->assertForbidden();

        $this->actingAs($this->pmo)
            ->get("/proyectos/{$this->project->getKey()}/inicio/acta")
            ->assertStatus(200)
            ->assertSee('Solo lectura');

        $this->actingAs($this->pmo)
            ->put("/proyectos/{$this->project->getKey()}/inicio/acta", [
                'objective' => 'PMO no edita',
            ])
            ->assertForbidden();
    }
}
