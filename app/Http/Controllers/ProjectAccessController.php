<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use App\Services\PortfolioService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ProjectAccessController extends Controller
{
    public function __construct(
        private readonly PortfolioService $portfolioService,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Project::class);

        /** @var User $user */
        $user = $request->user();

        $filters = [
            'search' => $request->string('search')->toString(),
            'phase' => $request->string('phase')->toString(),
            'status' => $request->string('status')->toString(),
            'manager_id' => $request->string('manager_id')->toString(),
        ];

        return view('projects.index', [
            'projects' => $this->portfolioService->listForUser($user, $filters),
            'filters' => $filters,
            'phases' => ProjectPhase::ordered(),
            'statuses' => ProjectStatus::cases(),
            'managers' => $user->isSuperadmin() ? $this->portfolioService->activeManagers() : collect(),
            'isSuperadmin' => $user->isSuperadmin(),
        ]);
    }

    public function show(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        /** @var User $user */
        $user = $request->user();

        return view('projects.show', [
            'project' => $project,
            'readOnly' => $user->isSuperadmin(),
        ]);
    }
}
