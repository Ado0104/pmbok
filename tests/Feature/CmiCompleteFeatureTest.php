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

class CmiCompleteFeatureTest extends TestCase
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
            'password' => 'Clave123!',
            'role' => UserRole::Superadmin,
            'is_active' => true,
        ]);

        $this->managerA = User::create([
            'name' => 'Gerente A',
            'email' => 'ga@utpl.edu.ec',
            'password' => 'Clave123!',
            'role' => UserRole::Administrador,
            'is_active' => true,
        ]);

        $this->managerB = User::create([
            'name' => 'Gerente B',
            'email' => 'gb@utpl.edu.ec',
            'password' => 'Clave123!',
            'role' => UserRole::Administrador,
            'is_active' => true,
        ]);

        $portfolio = new PortfolioService(new AuditService);
        $this->project = $portfolio->create([
            'code' => 'PRJ-EXP-F',
            'name' => 'Proyecto CMI Completo',
            'sponsor_name' => 'Sponsor',
            'manager_id' => (string) $this->managerA->getKey(),
            'budget_preliminary' => 25000,
        ], $this->pmo, Request::create('/admin/proyectos', 'POST'));
    }

    public function test_threshold_config_and_pdf_excel_exports_respect_rbac(): void
    {
        // Solo Superadmin configura umbrales
        $this->actingAs($this->managerA)
            ->get('/admin/cmi/umbrales')
            ->assertStatus(403);

        $this->actingAs($this->pmo)
            ->put('/admin/cmi/umbrales', [
                'cpi_green_min' => 0.96,
                'cpi_yellow_min' => 0.88,
                'spi_green_min' => 0.96,
                'spi_yellow_min' => 0.88,
                'days_yellow_min' => 12,
                'days_red_min' => 25,
                'high_risks_yellow_min' => 1,
                'high_risks_red_min' => 3,
                'client_incidents_yellow_min' => 1,
                'client_incidents_red_min' => 3,
                'satisfaction_green_min' => 4.0,
                'satisfaction_yellow_min' => 3.0,
            ])
            ->assertRedirect('/admin/cmi/umbrales');

        // Exportación de proyecto respetando aislamiento
        $this->actingAs($this->managerB)
            ->get("/proyectos/{$this->project->getKey()}/cmi/exportar/pdf")
            ->assertStatus(403);

        $pdfResp = $this->actingAs($this->managerA)
            ->get("/proyectos/{$this->project->getKey()}/cmi/exportar/pdf");
        $pdfResp->assertStatus(200);
        $this->assertSame('application/pdf', $pdfResp->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-1.4', (string) $pdfResp->getContent());

        $xlsxResp = $this->actingAs($this->managerA)
            ->get("/proyectos/{$this->project->getKey()}/cmi/exportar/excel");
        $xlsxResp->assertStatus(200);
        $this->assertStringContainsString('spreadsheetml', (string) $xlsxResp->headers->get('Content-Type'));

        // Exportación de portafolio solo Superadmin
        $this->actingAs($this->managerA)
            ->get('/cmi/portafolio/exportar/pdf')
            ->assertStatus(403);

        $this->actingAs($this->pmo)
            ->get('/cmi/portafolio/exportar/pdf')
            ->assertStatus(200);

        $this->actingAs($this->pmo)
            ->get('/cmi/portafolio/exportar/excel')
            ->assertStatus(200);
    }
}
