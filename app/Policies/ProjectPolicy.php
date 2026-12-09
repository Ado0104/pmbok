<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, Project $project): bool
    {
        if ($user->isSuperadmin()) {
            return true;
        }

        return (string) $project->manager_id === (string) $user->getKey();
    }

    public function create(User $user): bool
    {
        return $user->isSuperadmin();
    }

    public function managePortfolio(User $user, Project $project): bool
    {
        return $user->isSuperadmin();
    }

    public function approvePhase(User $user, Project $project): bool
    {
        return $user->isSuperadmin();
    }

    public function update(User $user, Project $project): bool
    {
        return $user->isManager() && (string) $project->manager_id === (string) $user->getKey();
    }
}
