<?php

declare(strict_types=1);

namespace App\Http\Controllers\Planning;

use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Enums\RiskStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Planning\SaveRiskRequest;
use App\Models\Project;
use App\Models\ProjectRisk;
use App\Models\User;
use App\Services\RiskService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class RiskController extends Controller
{
    public function __construct(
        private readonly RiskService $riskService,
    ) {}

    public function index(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        /** @var User $user */
        $user = $request->user();

        $canEdit = $user->can('update', $project)
            && $project->status !== ProjectStatus::Cerrado
            && in_array($project->current_phase, [
                ProjectPhase::Planificacion,
                ProjectPhase::Ejecucion,
                ProjectPhase::SeguimientoControl,
            ], true);

        return view('projects.planning.risks', [
            'project' => $project,
            'risks' => $this->riskService->listForProject($project),
            'statuses' => RiskStatus::cases(),
            'canEdit' => $canEdit,
            'readOnly' => ! $canEdit,
        ]);
    }

    public function store(SaveRiskRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);

        /** @var User $actor */
        $actor = $request->user();

        /** @var array{
         *     code: string,
         *     title: string,
         *     description?: string|null,
         *     category: string,
         *     probability: int|string,
         *     impact: int|string,
         *     response_strategy: string,
         *     owner_name: string,
         *     triggers?: string|null,
         *     status?: string|null
         * } $data */
        $data = $request->validated();

        try {
            $this->riskService->create($project, $data, $actor, $request);
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['risk' => $exception->getMessage()]);
        }

        return redirect()
            ->route('projects.planning.risks.index', $project)
            ->with('status', 'Riesgo registrado con severidad calculada.');
    }

    public function update(SaveRiskRequest $request, Project $project, ProjectRisk $risk): RedirectResponse
    {
        Gate::authorize('update', $project);

        if ((string) $risk->project_id !== (string) $project->getKey()) {
            abort(404);
        }

        /** @var User $actor */
        $actor = $request->user();

        /** @var array{
         *     code: string,
         *     title: string,
         *     description?: string|null,
         *     category: string,
         *     probability: int|string,
         *     impact: int|string,
         *     response_strategy: string,
         *     owner_name: string,
         *     triggers?: string|null,
         *     status?: string|null
         * } $data */
        $data = $request->validated();

        try {
            $this->riskService->update($project, $risk, $data, $actor, $request);
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['risk' => $exception->getMessage()]);
        }

        return redirect()
            ->route('projects.planning.risks.index', $project)
            ->with('status', 'Riesgo actualizado correctamente.');
    }

    public function destroy(Request $request, Project $project, ProjectRisk $risk): RedirectResponse
    {
        Gate::authorize('update', $project);

        if ((string) $risk->project_id !== (string) $project->getKey()) {
            abort(404);
        }

        /** @var User $actor */
        $actor = $request->user();

        try {
            $this->riskService->delete($project, $risk, $actor, $request);
        } catch (DomainException $exception) {
            return back()->withErrors(['risk' => $exception->getMessage()]);
        }

        return redirect()
            ->route('projects.planning.risks.index', $project)
            ->with('status', 'Riesgo eliminado del registro.');
    }
}
