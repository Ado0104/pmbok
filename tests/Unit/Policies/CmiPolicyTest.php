<?php

declare(strict_types=1);

namespace Tests\Unit\Policies;

use App\Enums\UserRole;
use App\Models\Project;
use App\Models\User;
use App\Policies\CmiPolicy;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

class CmiPolicyTest extends TestCase
{
    use RefreshesMongoDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->refreshMongoDatabase();
    }

    public function test_cmi_policy_enforces_portfolio_and_project_isolation(): void
    {
        $policy = new CmiPolicy;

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

        $projectA = Project::create([
            'code' => 'PRJ-A',
            'name' => 'Proyecto A',
            'manager_id' => (string) $managerA->getKey(),
            'status' => 'activo',
            'current_phase' => 'inicio',
        ]);

        $this->assertTrue($policy->viewPortfolio($pmo));
        $this->assertFalse($policy->viewPortfolio($managerA));

        $this->assertTrue($policy->viewProject($pmo, $projectA));
        $this->assertTrue($policy->viewProject($managerA, $projectA));
        $this->assertFalse($policy->viewProject($managerB, $projectA));
    }
}
