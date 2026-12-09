<?php

declare(strict_types=1);

namespace Tests\Unit\Policies;

use App\Enums\UserRole;
use App\Models\User;
use App\Policies\UserPolicy;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

class UserPolicyTest extends TestCase
{
    use RefreshesMongoDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->refreshMongoDatabase();
    }

    public function test_superadmin_can_manage_other_users_but_cannot_deactivate_self(): void
    {
        $policy = new UserPolicy;

        $superadmin = User::create([
            'name' => 'PMO',
            'email' => 'pmo@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Superadmin,
            'is_active' => true,
        ]);

        $manager = User::create([
            'name' => 'Gerente',
            'email' => 'gerente@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Administrador,
            'is_active' => true,
        ]);

        $this->assertTrue($policy->viewAny($superadmin));
        $this->assertTrue($policy->create($superadmin));
        $this->assertTrue($policy->update($superadmin, $manager));
        $this->assertTrue($policy->toggleActive($superadmin, $manager));
        $this->assertFalse($policy->toggleActive($superadmin, $superadmin));
    }

    public function test_manager_is_denied_all_user_management_actions(): void
    {
        $policy = new UserPolicy;

        $manager = User::create([
            'name' => 'Gerente',
            'email' => 'gerente@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Administrador,
            'is_active' => true,
        ]);

        $other = User::create([
            'name' => 'Otro',
            'email' => 'otro@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Administrador,
            'is_active' => true,
        ]);

        $this->assertFalse($policy->viewAny($manager));
        $this->assertFalse($policy->create($manager));
        $this->assertFalse($policy->update($manager, $other));
        $this->assertFalse($policy->toggleActive($manager, $other));
    }
}
