<?php

declare(strict_types=1);

namespace App\Http\Controllers\Monitoring;

use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Monitoring\DecideChangeRequestRequest;
use App\Http\Requests\Monitoring\StoreChangeRequestRequest;
use App\Models\ChangeRequest;
use App\Models\Project;
use App\Models\User;
use App\Services\ChangeRequestService;
use App\Services\PlanningService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ChangeRequestController extends Controller
{
    public function __construct(
        private readonly ChangeRequestService $crService,
        private readonly PlanningService $planningService,
    ) {}

    public function index(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        /** @var User $user */
        $user = $request->user();
        $canRequest = $user->can('update', $project)
            && $project->status !== ProjectStatus::Cerrado
            && in_array($project->current_phase, [ProjectPhase::Ejecucion, ProjectPhase::SeguimientoControl], true);
        $canApprove = $user->can('approvePhase', $project)
            && $project->status !== ProjectStatus::Cerrado
            && in_array($project->current_phase, [ProjectPhase::Ejecucion, ProjectPhase::SeguimientoControl], true);

        return view('projects.monitoring.changes', [
            'project' => $project,
            'changes' => $this->crService->listForProject($project),
            'versions' => $this->planningService->baselineVersionsForProject($project),
            'canRequest' => $canRequest,
            'canApprove' => $canApprove,
        ]);
    }

    public function store(StoreChangeRequestRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);

        /** @var User $actor */
        $actor = $request->user();

        /** @var array{
         *     code: string,
         *     title: string,
         *     description: string,
         *     justification: string,
         *     impact_scope: string,
         *     impact_schedule_days: int|string,
         *     impact_cost: float|int|string
         * } $data */
        $data = $request->validated();

        try {
            $this->crService->create($project, $data, $actor, $request);
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['change' => $exception->getMessage()]);
        }

        return redirect()
            ->route('projects.monitoring.changes.index', $project)
            ->with('status', 'Solicitud de cambio enviada para revisión de la PMO.');
    }

    public function approve(DecideChangeRequestRequest $request, Project $project, ChangeRequest $changeRequest): RedirectResponse
    {
        Gate::authorize('approvePhase', $project);

        if ((string) $changeRequest->project_id !== (string) $project->getKey()) {
            abort(404);
        }

        /** @var User $approver */
        $approver = $request->user();

        /** @var array{decision_comment?: string|null} $data */
        $data = $request->validated();

        try {
            $cr = $this->crService->approve($project, $changeRequest, $data['decision_comment'] ?? null, $approver, $request);
        } catch (DomainException $exception) {
            return back()->withErrors(['change' => $exception->getMessage()]);
        }

        return redirect()
            ->route('projects.monitoring.changes.index', $project)
            ->with('status', "Solicitud aprobada: se creó la línea base v{$cr->resulting_baseline_version}.");
    }

    public function reject(DecideChangeRequestRequest $request, Project $project, ChangeRequest $changeRequest): RedirectResponse
    {
        Gate::authorize('approvePhase', $project);

        if ((string) $changeRequest->project_id !== (string) $project->getKey()) {
            abort(404);
        }

        $validated = $request->validate([
            'decision_comment' => ['required', 'string', 'max:1000'],
        ], [
            'decision_comment.required' => 'Debes indicar el motivo del rechazo.',
        ]);

        /** @var User $approver */
        $approver = $request->user();

        try {
            $this->crService->reject($project, $changeRequest, (string) $validated['decision_comment'], $approver, $request);
        } catch (DomainException $exception) {
            return back()->withErrors(['change' => $exception->getMessage()]);
        }

        return redirect()
            ->route('projects.monitoring.changes.index', $project)
            ->with('status', 'Solicitud de cambio rechazada.');
    }
}
