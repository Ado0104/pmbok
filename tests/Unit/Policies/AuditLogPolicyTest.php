<?php

declare(strict_types=1);

namespace Tests\Unit\Policies;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;
use App\Policies\AuditLogPolicy;
use Tests\TestCase;

class AuditLogPolicyTest extends TestCase
{
    public function test_only_superadmin_can_view_audit_logs(): void
    {
        $policy = new AuditLogPolicy;

        $superadmin = new User(['role' => UserRole::Superadmin, 'is_active' => true]);
        $manager = new User(['role' => UserRole::Administrador, 'is_active' => true]);
        $log = new AuditLog(['action' => 'user.created']);

        $this->assertTrue($policy->viewAny($superadmin));
        $this->assertTrue($policy->view($superadmin, $log));

        $this->assertFalse($policy->viewAny($manager));
        $this->assertFalse($policy->view($manager, $log));
    }
}
