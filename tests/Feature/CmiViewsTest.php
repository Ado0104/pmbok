<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Services\AuditService;
use App\Services\PortfolioService;
use Illuminate\Http\Request;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

class CmiViewsTest extends TestCase
{
    use RefreshesMongoDatabase;

    private User $pmo;

    private User $managerA;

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
            'name' => 'Gerente Alpha',
            'email' => 'a@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Administrador,
            'is_active' => true,
        ]);
    }

    public function test_project_and_portfolio_cmi_views_render_kpis_charts_and_alerts(): void
    {
        $portfolio = new PortfolioService(new AuditService);
        $req = Request::create('/admin/proyectos', 'POST');

        $p1 = $portfolio->create([
            'code' => 'PRJ-OK',
            'name' => 'Sistema Saludable',
            'sponsor_name' => 'Sponsor',
            'manager_id' => (string) $this->managerA->getKey(),
            'budget_preliminary' => 25000,
        ], $this->pmo, $req);

        $p2 = $portfolio->create([
            'code' => 'PRJ-PAUSA',
            'name' => 'Sistema En Riesgo',
            'sponsor_name' => 'Sponsor',
            'manager_id' => (string) $this->managerA->getKey(),
            'budget_preliminary' => 40000,
        ], $this->pmo, $req);
        $p2->status = ProjectStatus::EnPausa;
        $p2->save();

        $this->actingAs($this->managerA)
            ->get("/proyectos/{$p1->getKey()}/cmi")
            ->assertStatus(200)
            ->assertSee('Cuadro de Mando Integral del Proyecto')
            ->assertSee('Días en fase actual')
            ->assertSee('Financiera')
            ->assertSee('Cliente / Interesados')
            ->assertSee('Procesos internos')
            ->assertSee('Aprendizaje y crecimiento')
            ->assertSee('data-chart', false);

        $this->actingAs($this->pmo)
            ->get('/cmi/portafolio')
            ->assertStatus(200)
            ->assertSee('Cuadro de Mando Integral del Portafolio')
            ->assertSee('Distribución por fase')
            ->assertSee('Distribución por gerente')
            ->assertSee('Proyectos con alertas')
            ->assertSee('PRJ-PAUSA')
            ->assertSee('Gerente Alpha')
            ->assertSee('data-chart', false);
    }

    public function test_portfolio_cmi_renders_empty_state_when_no_projects_exist(): void
    {
        $this->actingAs($this->pmo)
            ->get('/cmi/portafolio')
            ->assertStatus(200)
            ->assertSee('No hay proyectos registrados en el portafolio todavía.');
    }
}
