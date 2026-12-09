<?php

declare(strict_types=1);

namespace App\Http\Controllers\Planning;

use App\Enums\DevelopmentApproach;
use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Enums\RaciRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Planning\ApproveBaselineRequest;
use App\Http\Requests\Planning\SaveGovernanceRequest;
use App\Http\Requests\Planning\SaveScheduleBudgetRequest;
use App\Http\Requests\Planning\SaveScopeApproachRequest;
use App\Models\Project;
use App\Models\User;
use App\Services\PhaseEngineService;
use App\Services\PlanningService;
use App\Services\RiskService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PlanningController extends Controller
{
    public function __construct(
        private readonly PlanningService $planningService,
        private readonly RiskService $riskService,
        private readonly PhaseEngineService $phaseEngine,
    ) {}

    public function show(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        /** @var User $user */
        $user = $request->user();

        $plan = $this->planningService->forProject($project);
        $risks = $this->riskService->listForProject($project);
        $versions = $this->planningService->baselineVersionsForProject($project);
        $gantt = $this->planningService->buildGanttTimeline($plan);

        $canEditPhase = $user->can('update', $project)
            && $project->current_phase === ProjectPhase::Planificacion
            && $project->status !== ProjectStatus::Cerrado
            && $this->phaseEngine->pendingTransition($project) === null;

        $isFrozen = $plan !== null && $plan->isFrozen();

        return view('projects.planning.show', [
            'project' => $project,
            'plan' => $plan,
            'risks' => $risks,
            'versions' => $versions,
            'gantt' => $gantt,
            'approaches' => DevelopmentApproach::cases(),
            'raciRoles' => RaciRole::cases(),
            'canEditPhase' => $canEditPhase,
            'canEditBaselines' => $canEditPhase && ! $isFrozen,
            'isFrozen' => $isFrozen,
            'readOnly' => ! $canEditPhase,
        ]);
    }

    public function saveScopeApproach(SaveScopeApproachRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);

        /** @var User $actor */
        $actor = $request->user();

        /** @var array{
         *     development_approach: string,
         *     approach_rationale: string,
         *     scope_items: list<array{
         *         code: string,
         *         title: string,
         *         type: string,
         *         parent_code?: string|null,
         *         description?: string|null,
         *         acceptance_criteria?: string|null,
         *         estimated_hours?: float|int|string|null,
         *         planned_cost?: float|int|string|null
         *     }>
         * } $data */
        $data = $request->validated();

        try {
            $this->planningService->saveScopeApproach($project, $data, $actor, $request);
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['planning' => $exception->getMessage()]);
        }

        return redirect()
            ->route('projects.planning.show', $project)
            ->with('status', 'Enfoque de desarrollo y alcance (EDT/Backlog) guardados correctamente.');
    }

    public function saveScheduleAndBudget(SaveScheduleBudgetRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);

        /** @var User $actor */
        $actor = $request->user();

        /** @var array{
         *     schedule_activities: list<array{
         *         code: string,
         *         name: string,
         *         start_date: string,
         *         end_date: string,
         *         dependency_code?: string|null,
         *         is_milestone?: bool|int|string|null,
         *         scope_item_code?: string|null
         *     }>,
         *     budget_items: list<array{
         *         code: string,
         *         category: string,
         *         description: string,
         *         planned_amount: float|int|string
         *     }>
         * } $data */
        $data = $request->validated();

        try {
            $this->planningService->saveScheduleAndBudget($project, $data, $actor, $request);
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['planning' => $exception->getMessage()]);
        }

        return redirect()
            ->route('projects.planning.show', $project)
            ->with('status', 'Cronograma Gantt y presupuesto por partidas guardados correctamente.');
    }

    public function saveGovernance(SaveGovernanceRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);

        /** @var User $actor */
        $actor = $request->user();

        /** @var array{
         *     raci_entries: list<array{deliverable_or_activity: string, role_name: string, responsible_name: string, raci: string}>,
         *     communication_plans: list<array{audience: string, channel: string, frequency: string, owner: string, content_purpose: string}>,
         *     quality_criteria: list<array{deliverable_name: string, metric: string, acceptance_criteria: string, verification_method: string}>
         * } $data */
        $data = $request->validated();

        try {
            $this->planningService->saveGovernance($project, $data, $actor, $request);
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['planning' => $exception->getMessage()]);
        }

        return redirect()
            ->route('projects.planning.show', $project)
            ->with('status', 'Matriz RACI, comunicaciones y criterios de calidad guardados.');
    }

    public function approveBaseline(ApproveBaselineRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);

        /** @var User $actor */
        $actor = $request->user();

        /** @var array{approval_comment?: string|null} $data */
        $data = $request->validated();

        try {
            $this->planningService->approveBaseline($project, $data['approval_comment'] ?? null, $actor, $request);
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['planning' => $exception->getMessage()]);
        }

        return redirect()
            ->route('projects.planning.show', $project)
            ->with('status', 'Planificación aprobada: líneas base de alcance, cronograma y costo congeladas (v1).');
    }
}
