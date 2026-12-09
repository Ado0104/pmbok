<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\User;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

class PortfolioManagementTest extends TestCase
{
    use RefreshesMongoDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->refreshMongoDatabase();
    }

    public function test_superadmin_can_create_edit_and_filter_projects_in_portfolio(): void
    {
        $pmo = User::create([
            'name' => 'Líder PMO',
            'email' => 'pmo@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Superadmin,
            'is_active' => true,
        ]);

        $managerA = User::create([
            'name' => 'Gerente A',
            'email' => 'a@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Administrador,
            'is_active' => true,
        ]);

        $managerB = User::create([
            'name' => 'Gerente B',
            'email' => 'b@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Administrador,
            'is_active' => true,
        ]);

        $this->actingAs($pmo)
            ->get('/admin/proyectos/crear')
            ->assertStatus(200)
            ->assertSee('Nuevo proyecto');

        $this->actingAs($pmo)->post('/admin/proyectos', [
            'code' => 'PRJ-201',
            'name' => 'Sistema de Matrícula',
            'description' => 'Proyecto crítico',
            'sponsor_name' => 'Dirección Académica',
            'manager_id' => (string) $managerA->getKey(),
            'planned_start_date' => '2026-12-01',
            'planned_end_date' => '2027-03-31',
            'budget_preliminary' => '25000',
        ])->assertRedirect('/proyectos');

        $project = Project::query()->where('code', 'PRJ-201')->first();
        $this->assertNotNull($project);

        $this->actingAs($pmo)
            ->get("/admin/proyectos/{$project->getKey()}/editar")
            ->assertStatus(200)
            ->assertSee('Editar proyecto');

        $this->actingAs($pmo)->put("/admin/proyectos/{$project->getKey()}", [
            'code' => 'PRJ-201',
            'name' => 'Sistema de Matrícula v2',
            'description' => 'Actualizado',
            'sponsor_name' => 'Dirección Académica',
            'manager_id' => (string) $managerB->getKey(),
            'status' => ProjectStatus::EnPausa->value,
            'planned_start_date' => '2026-12-01',
            'planned_end_date' => '2027-04-30',
            'budget_preliminary' => '30000',
        ])->assertRedirect('/proyectos');

        $project->refresh();
        $this->assertSame('Sistema de Matrícula v2', $project->name);
        $this->assertSame((string) $managerB->getKey(), $project->manager_id);

        $this->actingAs($pmo)
            ->get('/proyectos?phase='.ProjectPhase::Inicio->value.'&status='.ProjectStatus::EnPausa->value)
            ->assertStatus(200)
            ->assertSee('Sistema de Matrícula v2');
    }

    public function test_manager_receives_403_for_admin_portfolio_routes(): void
    {
        $manager = User::create([
            'name' => 'Gerente A',
            'email' => 'a@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Administrador,
            'is_active' => true,
        ]);

        $project = Project::create([
            'code' => 'PRJ-202',
            'name' => 'App Móvil',
            'manager_id' => (string) $manager->getKey(),
            'status' => ProjectStatus::Activo,
            'current_phase' => ProjectPhase::Inicio,
        ]);

        $this->actingAs($manager)->get('/admin/proyectos/crear')->assertForbidden();
        $this->actingAs($manager)->post('/admin/proyectos', [
            'code' => 'PRJ-999',
            'name' => 'No permitido',
            'sponsor_name' => 'Sponsor',
            'manager_id' => (string) $manager->getKey(),
        ])->assertForbidden();
        $this->actingAs($manager)->get("/admin/proyectos/{$project->getKey()}/editar")->assertForbidden();
    }
}
