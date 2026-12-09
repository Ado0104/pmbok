<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ProjectPhase;
use App\Enums\RiskStatus;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\ProjectRisk;
use App\Models\User;
use App\Services\AuditService;
use App\Services\PortfolioService;
use Illuminate\Http\Request;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

class RiskManagementTest extends TestCase
{
    use RefreshesMongoDatabase;

    private User $pmo;

    private User $managerA;

    private User $managerB;

    private Project $projectA;

    private Project $projectB;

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
        $this->projectA = $portfolio->create([
            'code' => 'PRJ-RA',
            'name' => 'Proyecto Riesgos A',
            'sponsor_name' => 'Sponsor A',
            'manager_id' => (string) $this->managerA->getKey(),
        ], $this->pmo, Request::create('/admin/proyectos', 'POST'));
        $this->projectA->current_phase = ProjectPhase::Planificacion;
        $this->projectA->save();

        $this->projectB = $portfolio->create([
            'code' => 'PRJ-RB',
            'name' => 'Proyecto Riesgos B',
            'sponsor_name' => 'Sponsor B',
            'manager_id' => (string) $this->managerB->getKey(),
        ], $this->pmo, Request::create('/admin/proyectos', 'POST'));
        $this->projectB->current_phase = ProjectPhase::Planificacion;
        $this->projectB->save();
    }

    public function test_manager_can_create_update_and_delete_risks_with_cross_project_protection(): void
    {
        $this->actingAs($this->managerA)
            ->post("/proyectos/{$this->projectA->getKey()}/planificacion/riesgos", [
                'code' => 'RSK-01',
                'title' => 'Sobrecosto licencias',
                'category' => 'Costo',
                'probability' => 4,
                'impact' => 5,
                'response_strategy' => 'Usar stack open source.',
                'owner_name' => 'Gerente A',
                'triggers' => 'Cambio de licencia comercial',
            ])
            ->assertRedirect("/proyectos/{$this->projectA->getKey()}/planificacion/riesgos");

        $risk = ProjectRisk::query()->where('project_id', (string) $this->projectA->getKey())->firstOrFail();
        $this->assertSame(20, $risk->severity);

        // Gerente B no puede modificar riesgos de A aunque conozca el ID
        $this->actingAs($this->managerB)
            ->put("/proyectos/{$this->projectA->getKey()}/planificacion/riesgos/{$risk->getKey()}", [
                'code' => 'RSK-01',
                'title' => 'Hack',
                'category' => 'Costo',
                'probability' => 1,
                'impact' => 1,
                'response_strategy' => 'Nada',
                'owner_name' => 'Externo',
            ])
            ->assertStatus(403);

        // Protección contra IDOR en ruta mezclando projectB + risk de projectA
        $this->actingAs($this->managerB)
            ->delete("/proyectos/{$this->projectB->getKey()}/planificacion/riesgos/{$risk->getKey()}")
            ->assertStatus(404);

        $this->actingAs($this->managerA)
            ->put("/proyectos/{$this->projectA->getKey()}/planificacion/riesgos/{$risk->getKey()}", [
                'code' => 'RSK-01',
                'title' => 'Sobrecosto mitigado',
                'category' => 'Costo',
                'probability' => 2,
                'impact' => 3,
                'response_strategy' => 'Validado stack open source.',
                'owner_name' => 'Gerente A',
                'status' => RiskStatus::Mitigado->value,
            ])
            ->assertRedirect("/proyectos/{$this->projectA->getKey()}/planificacion/riesgos");

        $this->assertSame(6, $risk->fresh()?->severity);

        $this->actingAs($this->managerA)
            ->delete("/proyectos/{$this->projectA->getKey()}/planificacion/riesgos/{$risk->getKey()}")
            ->assertRedirect("/proyectos/{$this->projectA->getKey()}/planificacion/riesgos");

        $this->assertCount(0, ProjectRisk::query()->where('project_id', (string) $this->projectA->getKey())->get());
    }
}
