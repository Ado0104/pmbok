<?php

declare(strict_types=1);

namespace Tests\Unit\Policies;

use App\Enums\UserRole;
use App\Models\PhaseTemplate;
use App\Models\User;
use App\Policies\PhaseTemplatePolicy;
use Tests\TestCase;

class PhaseTemplatePolicyTest extends TestCase
{
    public function test_only_superadmin_can_view_and_update_phase_templates(): void
    {
        $policy = new PhaseTemplatePolicy;

        $superadmin = new User(['role' => UserRole::Superadmin, 'is_active' => true]);
        $manager = new User(['role' => UserRole::Administrador, 'is_active' => true]);
        $template = new PhaseTemplate(['phase' => 'inicio']);

        $this->assertTrue($policy->viewAny($superadmin));
        $this->assertTrue($policy->update($superadmin, $template));

        $this->assertFalse($policy->viewAny($manager));
        $this->assertFalse($policy->update($manager, $template));
    }
}
