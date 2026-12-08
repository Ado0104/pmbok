<?php

declare(strict_types=1);

namespace Tests\Unit\Policies;

use App\Enums\UserRole;
use App\Models\Project;
use App\Models\User;
use App\Policies\ProjectPolicy;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

class ProjectPolicyTest extends TestCase
{
    use RefreshesMongoDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->refreshMongoDatabase();
    }

    public function test_manager_can_view_and_update_only_assigned_projects(): void
    {
        $policy = new ProjectPolicy;

        $superadmin = User::create([
            'name' => 'PMO',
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

        $projectA = Project::create([
            'code' => 'PRJ-001',
            'name' => 'Proyecto Alfa',
            'manager_id' => (string) $managerA->getKey(),
            'status' => 'activo',
            'current_phase' => 'inicio',
        ]);

        $this->assertTrue($policy->viewAny($managerA));
        $this->assertTrue($policy->view($managerA, $projectA));
        $this->assertTrue($policy->update($managerA, $projectA));

        $this->assertFalse($policy->view($managerB, $projectA));
        $this->assertFalse($policy->update($managerB, $projectA));

        $this->assertTrue($policy->view($superadmin, $projectA));
        $this->assertFalse($policy->update($superadmin, $projectA));
        $this->assertTrue($policy->create($superadmin));
        $this->assertFalse($policy->create($managerA));
    }
}
