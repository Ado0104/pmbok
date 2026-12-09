<?php

declare(strict_types=1);

namespace App\Http\Controllers\Execution;

use App\Enums\IncidentOrigin;
use App\Enums\IncidentPriority;
use App\Enums\IncidentStatus;
use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Execution\StoreIncidentRequest;
use App\Http\Requests\Execution\UpdateIncidentRequest;
use App\Models\Project;
use App\Models\ProjectIncident;
use App\Models\User;
use App\Services\IncidentService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class IncidentController extends Controller
{
    public function __construct(
        private readonly IncidentService $incidentService,
    ) {}

    public function index(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        /** @var User $user */
        $user = $request->user();
        $statusFilter = $request->string('status')->toString();

        $canEdit = $user->can('update', $project)
            && $project->status !== ProjectStatus::Cerrado
            && in_array($project->current_phase, [ProjectPhase::Ejecucion, ProjectPhase::SeguimientoControl], true);

        return view('projects.execution.incidents', [
            'project' => $project,
            'incidents' => $this->incidentService->listForProject($project, $statusFilter),
            'priorities' => IncidentPriority::cases(),
            'origins' => IncidentOrigin::cases(),
            'statuses' => IncidentStatus::cases(),
            'statusFilter' => $statusFilter,
            'canEdit' => $canEdit,
            'readOnly' => ! $canEdit,
        ]);
    }

    public function store(StoreIncidentRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);

        /** @var User $actor */
        $actor = $request->user();

        /** @var array{
         *     code: string,
         *     title: string,
         *     description?: string|null,
         *     priority: string,
         *     origin?: string|null,
         *     assignee_name: string
         * } $data */
        $data = $request->validated();

        try {
            $this->incidentService->create($project, $data, $actor, $request);
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['incident' => $exception->getMessage()]);
        }

        return redirect()
            ->route('projects.execution.incidents.index', $project)
            ->with('status', 'Incidente registrado correctamente.');
    }

    public function update(UpdateIncidentRequest $request, Project $project, ProjectIncident $incident): RedirectResponse
    {
        Gate::authorize('update', $project);

        if ((string) $incident->project_id !== (string) $project->getKey()) {
            abort(404);
        }

        /** @var User $actor */
        $actor = $request->user();

        /** @var array{status: string, priority?: string|null, assignee_name?: string|null, resolution?: string|null} $data */
        $data = $request->validated();

        try {
            $this->incidentService->update($project, $incident, $data, $actor, $request);
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['incident' => $exception->getMessage()]);
        }

        return redirect()
            ->route('projects.execution.incidents.index', $project)
            ->with('status', 'Incidente actualizado.');
    }
}
