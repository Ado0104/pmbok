<?php

declare(strict_types=1);

namespace App\Http\Controllers\Execution;

use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Execution\LogTaskWorkRequest;
use App\Http\Requests\Execution\StoreExecutionTaskRequest;
use App\Http\Requests\Execution\UpdateTaskProgressRequest;
use App\Models\ExecutionTask;
use App\Models\Project;
use App\Models\User;
use App\Services\ExecutionTaskService;
use App\Services\PlanningService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class KanbanTaskController extends Controller
{
    public function __construct(
        private readonly ExecutionTaskService $taskService,
        private readonly PlanningService $planningService,
    ) {}

    public function index(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        /** @var User $user */
        $user = $request->user();
        $plan = $this->planningService->forProject($project);

        $canEdit = $user->can('update', $project)
            && $project->status !== ProjectStatus::Cerrado
            && in_array($project->current_phase, [ProjectPhase::Ejecucion, ProjectPhase::SeguimientoControl], true);

        return view('projects.execution.kanban', [
            'project' => $project,
            'board' => $this->taskService->kanbanBoard($project),
            'summary' => $this->taskService->summary($project),
            'statuses' => TaskStatus::ordered(),
            'plan' => $plan,
            'canEdit' => $canEdit,
            'readOnly' => ! $canEdit,
        ]);
    }

    public function store(StoreExecutionTaskRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);

        /** @var User $actor */
        $actor = $request->user();

        /** @var array{
         *     code: string,
         *     title: string,
         *     description?: string|null,
         *     assignee_name: string,
         *     status?: string|null,
         *     progress_percent?: int|string|null,
         *     start_date?: string|null,
         *     due_date?: string|null,
         *     scope_item_code?: string|null,
         *     schedule_activity_code?: string|null,
         *     estimated_cost?: float|int|string|null
         * } $data */
        $data = $request->validated();

        try {
            $this->taskService->create($project, $data, $actor, $request);
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['kanban' => $exception->getMessage()]);
        }

        return redirect()
            ->route('projects.execution.kanban.index', $project)
            ->with('status', 'Tarea agregada al tablero Kanban.');
    }

    public function update(UpdateTaskProgressRequest $request, Project $project, ExecutionTask $task): RedirectResponse
    {
        Gate::authorize('update', $project);

        if ((string) $task->project_id !== (string) $project->getKey()) {
            abort(404);
        }

        /** @var User $actor */
        $actor = $request->user();

        /** @var array{status: string, progress_percent: int|string, assignee_name?: string|null} $data */
        $data = $request->validated();

        try {
            $this->taskService->updateProgress($project, $task, $data, $actor, $request);
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['kanban' => $exception->getMessage()]);
        }

        return redirect()
            ->route('projects.execution.kanban.index', $project)
            ->with('status', 'Estado y avance de la tarea actualizados.');
    }

    public function logWork(LogTaskWorkRequest $request, Project $project, ExecutionTask $task): RedirectResponse
    {
        Gate::authorize('update', $project);

        if ((string) $task->project_id !== (string) $project->getKey()) {
            abort(404);
        }

        /** @var User $actor */
        $actor = $request->user();

        /** @var array{worker_name: string, hours: float|int|string, cost: float|int|string, note?: string|null} $data */
        $data = $request->validated();

        try {
            $this->taskService->logWork($project, $task, $data, $actor, $request);
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['kanban' => $exception->getMessage()]);
        }

        return redirect()
            ->route('projects.execution.kanban.index', $project)
            ->with('status', 'Horas y costo real (AC) registrados.');
    }

    public function destroy(Request $request, Project $project, ExecutionTask $task): RedirectResponse
    {
        Gate::authorize('update', $project);

        if ((string) $task->project_id !== (string) $project->getKey()) {
            abort(404);
        }

        /** @var User $actor */
        $actor = $request->user();

        try {
            $this->taskService->delete($project, $task, $actor, $request);
        } catch (DomainException $exception) {
            return back()->withErrors(['kanban' => $exception->getMessage()]);
        }

        return redirect()
            ->route('projects.execution.kanban.index', $project)
            ->with('status', 'Tarea eliminada del tablero Kanban.');
    }
}
