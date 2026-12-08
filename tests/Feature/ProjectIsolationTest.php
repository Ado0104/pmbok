<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Project;
use App\Models\User;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

class ProjectIsolationTest extends TestCase
{
    use RefreshesMongoDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->refreshMongoDatabase();
    }

    public function test_manager_only_sees_assigned_projects_and_gets_403_for_others(): void
    {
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

        $projectA = Project::create([
            'code' => 'PRJ-A',
            'name' => 'Sistema Académico',
            'manager_id' => (string) $managerA->getKey(),
            'status' => 'activo',
            'current_phase' => 'inicio',
        ]);

        $projectB = Project::create([
            'code' => 'PRJ-B',
            'name' => 'Portal Financiero',
            'manager_id' => (string) $managerB->getKey(),
            'status' => 'activo',
            'current_phase' => 'inicio',
        ]);

        $this->actingAs($managerA)
            ->get('/proyectos')
            ->assertStatus(200)
            ->assertSee('Sistema Académico')
            ->assertDontSee('Portal Financiero');

        $this->actingAs($managerA)
            ->get("/proyectos/{$projectA->getKey()}")
            ->assertStatus(200)
            ->assertSee('PRJ-A');

        $this->actingAs($managerA)
            ->get("/proyectos/{$projectB->getKey()}")
            ->assertForbidden();
    }

    public function test_superadmin_can_view_all_projects_in_read_only_mode(): void
    {
        $pmo = User::create([
            'name' => 'Líder PMO',
            'email' => 'pmo@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Superadmin,
            'is_active' => true,
        ]);

        $manager = User::create([
            'name' => 'Gerente A',
            'email' => 'a@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Administrador,
            'is_active' => true,
        ]);

        $project = Project::create([
            'code' => 'PRJ-A',
            'name' => 'Sistema Académico',
            'manager_id' => (string) $manager->getKey(),
            'status' => 'activo',
            'current_phase' => 'inicio',
        ]);

        $this->actingAs($pmo)
            ->get('/proyectos')
            ->assertStatus(200)
            ->assertSee('Sistema Académico');

        $this->actingAs($pmo)
            ->get("/proyectos/{$project->getKey()}")
            ->assertStatus(200)
            ->assertSee('Solo lectura (PMO)');
    }

    public function test_deactivated_user_session_is_terminated_by_middleware(): void
    {
        $manager = User::create([
            'name' => 'Gerente A',
            'email' => 'a@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Administrador,
            'is_active' => false,
        ]);

        $this->actingAs($manager)
            ->get('/proyectos')
            ->assertRedirect('/login');

        $this->assertGuest();
    }
}
