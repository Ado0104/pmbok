<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

class CmiPolicy
{
    public function viewPortfolio(User $user): bool
    {
        return $user->isSuperadmin();
    }

    public function viewProject(User $user, Project $project): bool
    {
        if ($user->isSuperadmin()) {
            return true;
        }

        return (string) $project->manager_id === (string) $user->getKey();
    }
}
