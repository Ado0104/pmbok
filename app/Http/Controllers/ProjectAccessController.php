<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\PmbokDomain;
use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use App\Services\PhaseEngineService;
use App\Services\PortfolioService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ProjectAccessController extends Controller
{
    public function __construct(
        private readonly PortfolioService $portfolioService,
        private readonly PhaseEngineService $phaseEngine,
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

        $project = $this->phaseEngine->ensureInitialized($project);
        $project->load('manager');

        /** @var User $user */
        $user = $request->user();

        $domainLabels = collect(PmbokDomain::cases())->mapWithKeys(
            static fn (PmbokDomain $domain): array => [$domain->value => $domain->label()]
        )->all();

        $phaseLabels = collect(ProjectPhase::ordered())->mapWithKeys(
            static fn (ProjectPhase $phase): array => [$phase->value => $phase->label()]
        )->all();
        $phaseLabels['cerrado'] = 'Proyecto cerrado';

        return view('projects.show', [
            'project' => $project,
            'readOnly' => $user->isSuperadmin(),
            'canManage' => $user->can('update', $project),
            'canApprove' => $user->can('approvePhase', $project),
            'orderedPhases' => ProjectPhase::ordered(),
            'deliverables' => $this->phaseEngine->deliverablesForPhase($project),
            'pendingRequired' => $this->phaseEngine->pendingRequiredDeliverables($project),
            'pendingTransition' => $this->phaseEngine->pendingTransition($project),
            'canRequestTransition' => $this->phaseEngine->canRequestTransition($project),
            'transitions' => array_reverse($project->phase_transitions ?? []),
            'domainLabels' => $domainLabels,
            'phaseLabels' => $phaseLabels,
        ]);
    }
}
