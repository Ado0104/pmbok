<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PmbokDomain;
use App\Enums\UserRole;
use App\Models\PhaseTemplate;
use App\Models\User;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

class PhaseTemplateManagementTest extends TestCase
{
    use RefreshesMongoDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->refreshMongoDatabase();
    }

    public function test_superadmin_can_view_and_update_phase_deliverables_config(): void
    {
        $pmo = User::create([
            'name' => 'Líder PMO',
            'email' => 'pmo@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Superadmin,
            'is_active' => true,
        ]);

        $this->actingAs($pmo)
            ->get('/admin/fases')
            ->assertStatus(200)
            ->assertSee('Configuración de fases y entregables')
            ->assertSee('Inicio')
            ->assertSee('Cierre');

        $this->actingAs($pmo)
            ->get('/admin/fases/inicio/editar')
            ->assertStatus(200)
            ->assertSee('INI-ACTA');

        $this->actingAs($pmo)->put('/admin/fases/inicio', [
            'deliverables' => [
                [
                    'code' => 'INI-ACTA',
                    'title' => 'Acta de constitución v2',
                    'description' => 'Objetivo y sponsor',
                    'pmbok_domains' => [PmbokDomain::Interesados->value],
                    'required' => '1',
                ],
                [
                    'code' => 'INI-CASO',
                    'title' => 'Caso de negocio',
                    'description' => 'Justificación económica',
                    'pmbok_domains' => [PmbokDomain::Entrega->value],
                    'required' => '0',
                ],
            ],
        ])->assertRedirect('/admin/fases');

        $template = PhaseTemplate::query()->where('phase', 'inicio')->first();
        $this->assertNotNull($template);
        $this->assertCount(2, $template->deliverables);
        $this->assertSame('Acta de constitución v2', $template->deliverables[0]['title']);
        $this->assertFalse($template->deliverables[1]['required']);
    }

    public function test_manager_cannot_access_phase_template_configuration(): void
    {
        $manager = User::create([
            'name' => 'Gerente A',
            'email' => 'a@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Administrador,
            'is_active' => true,
        ]);

        $this->actingAs($manager)->get('/admin/fases')->assertForbidden();
        $this->actingAs($manager)->get('/admin/fases/inicio/editar')->assertForbidden();
        $this->actingAs($manager)->put('/admin/fases/inicio', ['deliverables' => []])->assertForbidden();
    }
}
