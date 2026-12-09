<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\PhaseTemplate;
use App\Models\User;

class PhaseTemplatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperadmin();
    }

    public function update(User $user, ?PhaseTemplate $template = null): bool
    {
        return $user->isSuperadmin();
    }
}
