<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Project;
use App\Models\User;
use App\Services\AuditService;
use App\Services\PortfolioService;
use Illuminate\Http\Request;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

class CmiAccessTest extends TestCase
{
    use RefreshesMongoDatabase;

    private User $pmo;

    private User $managerA;

    private User $managerB;

    private Project $projectA;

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
        $this->projectA = $portfolio->create([
            'code' => 'PRJ-CMI-A',
            'name' => 'Proyecto CMI Alfa',
            'sponsor_name' => 'Sponsor',
            'manager_id' => (string) $this->managerA->getKey(),
        ], $this->pmo, Request::create('/admin/proyectos', 'POST'));
    }

    public function test_role_based_access_to_project_and_portfolio_cmi(): void
    {
        $this->actingAs($this->managerA)
            ->get("/proyectos/{$this->projectA->getKey()}/cmi")
            ->assertStatus(200)
            ->assertSee('Proyecto CMI Alfa');

        $this->actingAs($this->managerB)
            ->get("/proyectos/{$this->projectA->getKey()}/cmi")
            ->assertForbidden();

        $this->actingAs($this->managerA)
            ->get('/cmi/portafolio')
            ->assertForbidden();

        $this->actingAs($this->pmo)
            ->get('/cmi/portafolio')
            ->assertStatus(200)
            ->assertSee('Cuadro de Mando Integral del Portafolio');

        $this->actingAs($this->pmo)
            ->get("/proyectos/{$this->projectA->getKey()}/cmi")
            ->assertStatus(200)
            ->assertSee('Proyecto CMI Alfa');
    }
}
