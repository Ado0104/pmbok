<?php

declare(strict_types=1);

namespace App\Http\Controllers\Execution;

use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Execution\DecideDeliverableRequest;
use App\Http\Requests\Execution\StoreExecutionDeliverableRequest;
use App\Models\ExecutionDeliverable;
use App\Models\Project;
use App\Models\User;
use App\Services\ExecutionDeliverableService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ExecutionDeliverableController extends Controller
{
    public function __construct(
        private readonly ExecutionDeliverableService $deliverableService,
    ) {}

    public function index(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        /** @var User $user */
        $user = $request->user();

        $canEdit = $user->can('update', $project)
            && $project->status !== ProjectStatus::Cerrado
            && in_array($project->current_phase, [ProjectPhase::Ejecucion, ProjectPhase::SeguimientoControl], true);

        return view('projects.execution.deliverables', [
            'project' => $project,
            'deliverables' => $this->deliverableService->listForProject($project),
            'canEdit' => $canEdit,
            'readOnly' => ! $canEdit,
        ]);
    }

    public function store(StoreExecutionDeliverableRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);

        /** @var User $actor */
        $actor = $request->user();

        /** @var array{code: string, title: string, description?: string|null, acceptance_criteria?: string|null} $data */
        $data = $request->validated();

        try {
            $this->deliverableService->create($project, $data, $actor, $request);
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['deliverable' => $exception->getMessage()]);
        }

        return redirect()
            ->route('projects.execution.deliverables.index', $project)
            ->with('status', 'Entregable operativo registrado.');
    }

    public function submit(Request $request, Project $project, ExecutionDeliverable $deliverable): RedirectResponse
    {
        Gate::authorize('update', $project);

        if ((string) $deliverable->project_id !== (string) $project->getKey()) {
            abort(404);
        }

        $validated = $request->validate([
            'client_name' => ['required', 'string', 'max:120'],
        ], [
            'client_name.required' => 'Debes indicar el nombre del representante del cliente.',
        ]);

        /** @var User $actor */
        $actor = $request->user();

        try {
            $this->deliverableService->submitToClient($project, $deliverable, (string) $validated['client_name'], $actor, $request);
        } catch (DomainException $exception) {
            return back()->withErrors(['deliverable' => $exception->getMessage()]);
        }

        return redirect()
            ->route('projects.execution.deliverables.index', $project)
            ->with('status', 'Entregable presentado al cliente para revisión.');
    }

    public function decide(DecideDeliverableRequest $request, Project $project, ExecutionDeliverable $deliverable): RedirectResponse
    {
        Gate::authorize('update', $project);

        if ((string) $deliverable->project_id !== (string) $project->getKey()) {
            abort(404);
        }

        /** @var User $actor */
        $actor = $request->user();

        /** @var array{decision: string, client_name: string, comment?: string|null} $data */
        $data = $request->validated();

        try {
            $this->deliverableService->decideClientAcceptance(
                $project,
                $deliverable,
                $data['decision'],
                $data['client_name'],
                $data['comment'] ?? null,
                $actor,
                $request,
            );
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['deliverable' => $exception->getMessage()]);
        }

        $msg = $data['decision'] === 'aceptado'
            ? 'Entregable aceptado formalmente por el cliente.'
            : 'Entregable rechazado: ha vuelto a estado «En trabajo» con el motivo registrado.';

        return redirect()
            ->route('projects.execution.deliverables.index', $project)
            ->with('status', $msg);
    }
}
