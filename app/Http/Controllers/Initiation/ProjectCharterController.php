<?php

declare(strict_types=1);

namespace App\Http\Controllers\Initiation;

use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Initiation\ApproveCharterRequest;
use App\Http\Requests\Initiation\SaveCharterRequest;
use App\Models\Project;
use App\Models\User;
use App\Services\InitiationCharterService;
use App\Services\PhaseEngineService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ProjectCharterController extends Controller
{
    public function __construct(
        private readonly InitiationCharterService $charterService,
        private readonly PhaseEngineService $phaseEngine,
    ) {}

    public function show(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        /** @var User $user */
        $user = $request->user();

        $canEdit = $user->can('update', $project)
            && $project->current_phase === ProjectPhase::Inicio
            && $project->status !== ProjectStatus::Cerrado
            && $this->phaseEngine->pendingTransition($project) === null;

        return view('projects.initiation.charter', [
            'project' => $project,
            'charter' => $this->charterService->forProject($project),
            'canEdit' => $canEdit,
            'readOnly' => ! $canEdit,
        ]);
    }

    public function save(SaveCharterRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);

        /** @var User $actor */
        $actor = $request->user();

        /** @var array{
         *     objective: string,
         *     business_justification: string,
         *     high_level_scope: string,
         *     preliminary_budget: float|int|string,
         *     preliminary_start_date: string,
         *     preliminary_end_date: string,
         *     sponsor_name: string,
         *     assumptions?: string|null,
         *     constraints?: string|null
         * } $data */
        $data = $request->validated();

        try {
            $this->charterService->save($project, $data, $actor, $request);
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['charter' => $exception->getMessage()]);
        }

        return redirect()
            ->route('projects.initiation.charter.show', $project)
            ->with('status', 'Acta de Constitución guardada y auditada correctamente.');
    }

    public function approve(ApproveCharterRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);

        /** @var User $actor */
        $actor = $request->user();

        /** @var array{approved_by_sponsor_name: string, approved_at: string, approval_comment: string} $data */
        $data = $request->validated();

        try {
            $this->charterService->approveBySponsor($project, $data, $actor, $request);
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['charter' => $exception->getMessage()]);
        }

        return redirect()
            ->route('projects.initiation.charter.show', $project)
            ->with('status', 'Aprobación del sponsor registrada correctamente.');
    }
}
