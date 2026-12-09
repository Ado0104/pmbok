<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Models\ExecutionTask;
use App\Models\Project;
use App\Models\User;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

class ExecutionTaskService
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly PhaseEngineService $phaseEngine,
    ) {}

    /**
     * @return Collection<int, ExecutionTask>
     */
    public function listForProject(Project $project): Collection
    {
        return ExecutionTask::query()
            ->where('project_id', (string) $project->getKey())
            ->orderBy('code')
            ->get();
    }

    /**
     * @return array<string, list<ExecutionTask>>
     */
    public function kanbanBoard(Project $project): array
    {
        $board = [];
        foreach (TaskStatus::ordered() as $status) {
            $board[$status->value] = [];
        }

        foreach ($this->listForProject($project) as $task) {
            $board[$task->status->value][] = $task;
        }

        return $board;
    }

    /**
     * Resumen operativo y acumulado de horas/costo real (AC) del proyecto.
     *
     * @return array{
     *     total_tasks: int,
     *     completed_tasks: int,
     *     average_progress_percent: float,
     *     actual_hours: float,
     *     actual_cost: float
     * }
     */
    public function summary(Project $project): array
    {
        $tasks = $this->listForProject($project);
        $count = $tasks->count();
        if ($count === 0) {
            return [
                'total_tasks' => 0,
                'completed_tasks' => 0,
                'average_progress_percent' => 0.0,
                'actual_hours' => 0.0,
                'actual_cost' => 0.0,
            ];
        }

        $completed = 0;
        $progressSum = 0;
        $hours = 0.0;
        $cost = 0.0;

        foreach ($tasks as $task) {
            if ($task->status === TaskStatus::Completada) {
                $completed++;
            }
            $progressSum += $task->progress_percent;
            $hours += $task->actual_hours;
            $cost += $task->actual_cost;
        }

        return [
            'total_tasks' => $count,
            'completed_tasks' => $completed,
            'average_progress_percent' => round($progressSum / $count, 2),
            'actual_hours' => round($hours, 2),
            'actual_cost' => round($cost, 2),
        ];
    }

    /**
     * @param  array{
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
     * }  $data
     */
    public function create(Project $project, array $data, User $actor, Request $request): ExecutionTask
    {
        $this->guardExecutable($project);

        $code = mb_strtoupper(trim($data['code']));
        $exists = ExecutionTask::query()
            ->where('project_id', (string) $project->getKey())
            ->where('code', $code)
            ->exists();

        if ($exists) {
            throw new DomainException("Ya existe una tarea con el código {$code} en este proyecto.");
        }

        $status = ! empty($data['status']) ? TaskStatus::from((string) $data['status']) : TaskStatus::PorHacer;
        $progress = $status === TaskStatus::Completada ? 100 : max(0, min(100, (int) ($data['progress_percent'] ?? 0)));

        $task = ExecutionTask::create([
            'project_id' => (string) $project->getKey(),
            'code' => $code,
            'title' => trim($data['title']),
            'description' => isset($data['description']) ? trim((string) $data['description']) : null,
            'assignee_name' => trim($data['assignee_name']),
            'status' => $status,
            'progress_percent' => $progress,
            'start_date' => ! empty($data['start_date']) ? (string) $data['start_date'] : null,
            'due_date' => ! empty($data['due_date']) ? (string) $data['due_date'] : null,
            'scope_item_code' => ! empty($data['scope_item_code']) ? mb_strtoupper(trim((string) $data['scope_item_code'])) : null,
            'schedule_activity_code' => ! empty($data['schedule_activity_code']) ? mb_strtoupper(trim((string) $data['schedule_activity_code'])) : null,
            'estimated_cost' => max(0.0, round((float) ($data['estimated_cost'] ?? 0), 2)),
            'actual_hours' => 0.0,
            'actual_cost' => 0.0,
            'work_logs' => [],
        ]);

        $this->audit->record(
            action: 'execution_task.created',
            entityType: 'execution_task',
            entityId: (string) $task->getKey(),
            actor: $actor,
            oldValues: null,
            newValues: $this->snapshot($task),
            request: $request,
        );

        $this->syncExecutionDeliverable($project, $actor, $request);

        return $task;
    }

    /**
     * @param  array{
     *     status: string,
     *     progress_percent: int|string,
     *     assignee_name?: string|null
     * }  $data
     */
    public function updateProgress(Project $project, ExecutionTask $task, array $data, User $actor, Request $request): ExecutionTask
    {
        $this->guardExecutable($project);
        $this->guardBelongs($project, $task);

        $oldValues = $this->snapshot($task);
        $status = TaskStatus::from($data['status']);
        $progress = $status === TaskStatus::Completada ? 100 : max(0, min(100, (int) $data['progress_percent']));

        $task->status = $status;
        $task->progress_percent = $progress;
        if (! empty($data['assignee_name'])) {
            $task->assignee_name = trim((string) $data['assignee_name']);
        }
        $task->save();

        $this->audit->record(
            action: 'execution_task.updated',
            entityType: 'execution_task',
            entityId: (string) $task->getKey(),
            actor: $actor,
            oldValues: $oldValues,
            newValues: $this->snapshot($task),
            request: $request,
        );

        $this->syncExecutionDeliverable($project, $actor, $request);

        return $task;
    }

    /**
     * Registra horas trabajadas y costo real (AC) imputado a una tarea.
     *
     * @param  array{
     *     worker_name: string,
     *     hours: float|int|string,
     *     cost: float|int|string,
     *     note?: string|null
     * }  $data
     */
    public function logWork(Project $project, ExecutionTask $task, array $data, User $actor, Request $request): ExecutionTask
    {
        $this->guardExecutable($project);
        $this->guardBelongs($project, $task);

        $hours = round((float) $data['hours'], 2);
        $cost = round((float) $data['cost'], 2);
        if ($hours <= 0 || $cost < 0) {
            throw new DomainException('Las horas trabajadas deben ser mayores a 0 y el costo real no puede ser negativo.');
        }

        $oldValues = $this->snapshot($task);
        $logs = $task->work_logs ?? [];
        $logs[] = [
            'logged_at' => now()->toIso8601String(),
            'worker_name' => trim($data['worker_name']),
            'hours' => $hours,
            'cost' => $cost,
            'note' => isset($data['note']) ? trim((string) $data['note']) : null,
            'recorded_by_id' => (string) $actor->getKey(),
        ];

        $task->work_logs = $logs;
        $task->actual_hours = round($task->actual_hours + $hours, 2);
        $task->actual_cost = round($task->actual_cost + $cost, 2);
        $task->save();

        $this->audit->record(
            action: 'execution_task.work_logged',
            entityType: 'execution_task',
            entityId: (string) $task->getKey(),
            actor: $actor,
            oldValues: $oldValues,
            newValues: $this->snapshot($task),
            request: $request,
        );

        $this->syncExecutionDeliverable($project, $actor, $request);

        return $task;
    }

    public function delete(Project $project, ExecutionTask $task, User $actor, Request $request): void
    {
        $this->guardExecutable($project);
        $this->guardBelongs($project, $task);

        $oldValues = $this->snapshot($task);
        $id = (string) $task->getKey();
        $task->delete();

        $this->audit->record(
            action: 'execution_task.deleted',
            entityType: 'execution_task',
            entityId: $id,
            actor: $actor,
            oldValues: $oldValues,
            newValues: null,
            request: $request,
        );

        $this->syncExecutionDeliverable($project, $actor, $request);
    }

    private function syncExecutionDeliverable(Project $project, User $actor, Request $request): void
    {
        if ($project->current_phase !== ProjectPhase::Ejecucion || $this->phaseEngine->pendingTransition($project) !== null) {
            return;
        }

        $summary = $this->summary($project);
        $complete = $summary['total_tasks'] > 0 && ($summary['actual_hours'] > 0 || $summary['actual_cost'] > 0 || $summary['completed_tasks'] > 0);
        $note = $complete
            ? sprintf('%d tareas Kanban registradas, %.2f horas y $%s en costo real (AC).', $summary['total_tasks'], $summary['actual_hours'], number_format($summary['actual_cost'], 2))
            : 'Pendiente registrar tareas y horas/costos reales de ejecución.';

        $deliverables = $this->phaseEngine->deliverablesForPhase($project, ProjectPhase::Ejecucion);
        foreach ($deliverables as $item) {
            if (($item['code'] ?? null) === 'EJE-TAREAS-COSTOS') {
                $this->phaseEngine->syncDeliverable($project, ProjectPhase::Ejecucion, 'EJE-TAREAS-COSTOS', $complete, $note, $actor, $request);

                return;
            }
        }
    }

    private function guardExecutable(Project $project): void
    {
        if ($project->status === ProjectStatus::Cerrado) {
            throw new DomainException('No se pueden modificar tareas en un proyecto cerrado.');
        }

        if (! in_array($project->current_phase, [ProjectPhase::Ejecucion, ProjectPhase::SeguimientoControl], true)) {
            throw new DomainException('El tablero Kanban de ejecución solo opera en las fases Ejecución o Seguimiento y control.');
        }
    }

    private function guardBelongs(Project $project, ExecutionTask $task): void
    {
        if ((string) $task->project_id !== (string) $project->getKey()) {
            throw new DomainException('La tarea no pertenece al proyecto indicado.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(ExecutionTask $task): array
    {
        return [
            'project_id' => $task->project_id,
            'code' => $task->code,
            'title' => $task->title,
            'assignee_name' => $task->assignee_name,
            'status' => $task->status->value,
            'progress_percent' => $task->progress_percent,
            'actual_hours' => $task->actual_hours,
            'actual_cost' => $task->actual_cost,
        ];
    }
}
