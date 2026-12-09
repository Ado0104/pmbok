<?php

declare(strict_types=1);

namespace App\Http\Controllers\Initiation;

use App\Enums\PowerInterestLevel;
use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Enums\StakeholderQuadrant;
use App\Http\Controllers\Controller;
use App\Http\Requests\Initiation\StoreStakeholderRequest;
use App\Http\Requests\Initiation\UpdateStakeholderRequest;
use App\Models\Project;
use App\Models\Stakeholder;
use App\Models\User;
use App\Services\PhaseEngineService;
use App\Services\StakeholderService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class StakeholderController extends Controller
{
    public function __construct(
        private readonly StakeholderService $stakeholderService,
        private readonly PhaseEngineService $phaseEngine,
    ) {}

    public function index(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        /** @var User $user */
        $user = $request->user();

        $canEdit = $user->can('update', $project)
            && $project->current_phase === ProjectPhase::Inicio
            && $project->status !== ProjectStatus::Cerrado
            && $this->phaseEngine->pendingTransition($project) === null;

        return view('projects.initiation.stakeholders', [
            'project' => $project,
            'stakeholders' => $this->stakeholderService->listForProject($project),
            'matrix' => $this->stakeholderService->matrixForProject($project),
            'quadrants' => StakeholderQuadrant::cases(),
            'levels' => PowerInterestLevel::cases(),
            'canEdit' => $canEdit,
            'readOnly' => ! $canEdit,
        ]);
    }

    public function store(StoreStakeholderRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);

        /** @var User $actor */
        $actor = $request->user();

        /** @var array{name: string, role: string, organization?: string|null, power_level: string, interest_level: string, engagement_strategy: string, contact_info?: string|null} $data */
        $data = $request->validated();

        try {
            $this->stakeholderService->create($project, $data, $actor, $request);
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['stakeholder' => $exception->getMessage()]);
        }

        return redirect()
            ->route('projects.initiation.stakeholders.index', $project)
            ->with('status', 'Interesado registrado y ubicado en la matriz.');
    }

    public function update(UpdateStakeholderRequest $request, Project $project, Stakeholder $stakeholder): RedirectResponse
    {
        Gate::authorize('update', $project);

        /** @var User $actor */
        $actor = $request->user();

        /** @var array{name: string, role: string, organization?: string|null, power_level: string, interest_level: string, engagement_strategy: string, contact_info?: string|null} $data */
        $data = $request->validated();

        try {
            $this->stakeholderService->update($project, $stakeholder, $data, $actor, $request);
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['stakeholder' => $exception->getMessage()]);
        }

        return redirect()
            ->route('projects.initiation.stakeholders.index', $project)
            ->with('status', 'Interesado actualizado correctamente.');
    }

    public function destroy(Request $request, Project $project, Stakeholder $stakeholder): RedirectResponse
    {
        Gate::authorize('update', $project);

        /** @var User $actor */
        $actor = $request->user();

        try {
            $this->stakeholderService->delete($project, $stakeholder, $actor, $request);
        } catch (DomainException $exception) {
            return back()->withErrors(['stakeholder' => $exception->getMessage()]);
        }

        return redirect()
            ->route('projects.initiation.stakeholders.index', $project)
            ->with('status', 'Interesado eliminado del registro.');
    }
}
