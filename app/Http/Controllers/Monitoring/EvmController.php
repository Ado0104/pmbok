<?php

declare(strict_types=1);

namespace App\Http\Controllers\Monitoring;

use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Monitoring\StoreEvmSnapshotRequest;
use App\Models\Project;
use App\Models\User;
use App\Services\EvmService;
use App\Services\ExecutionTaskService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class EvmController extends Controller
{
    public function __construct(
        private readonly EvmService $evmService,
        private readonly ExecutionTaskService $taskService,
    ) {}

    public function index(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        /** @var User $user */
        $user = $request->user();
        $canEdit = $user->can('update', $project)
            && $project->status !== ProjectStatus::Cerrado
            && in_array($project->current_phase, [ProjectPhase::Ejecucion, ProjectPhase::SeguimientoControl], true);

        return view('projects.monitoring.evm', [
            'project' => $project,
            'latest' => $this->evmService->latestForProject($project),
            'history' => $this->evmService->historyForProject($project),
            'execSummary' => $this->taskService->summary($project),
            'canEdit' => $canEdit,
            'readOnly' => ! $canEdit,
        ]);
    }

    public function store(StoreEvmSnapshotRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);

        /** @var User $actor */
        $actor = $request->user();

        /** @var array{
         *     cutoff_date: string,
         *     planned_percent: float|int|string,
         *     earned_percent?: float|int|string|null,
         *     ac?: float|int|string|null,
         *     notes?: string|null
         * } $data */
        $data = $request->validated();

        try {
            $this->evmService->recordSnapshot($project, $data, $actor, $request);
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['evm' => $exception->getMessage()]);
        }

        return redirect()
            ->route('projects.monitoring.evm.index', $project)
            ->with('status', 'Medición de Valor Ganado (EVM) calculada y registrada.');
    }
}
