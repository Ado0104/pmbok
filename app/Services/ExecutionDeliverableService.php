<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\DeliverableAcceptanceStatus;
use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Models\ExecutionDeliverable;
use App\Models\Project;
use App\Models\User;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

class ExecutionDeliverableService
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly PhaseEngineService $phaseEngine,
    ) {}

    /**
     * @return Collection<int, ExecutionDeliverable>
     */
    public function listForProject(Project $project): Collection
    {
        return ExecutionDeliverable::query()
            ->where('project_id', (string) $project->getKey())
            ->orderBy('code')
            ->get();
    }

    /**
     * @param  array{
     *     code: string,
     *     title: string,
     *     description?: string|null,
     *     acceptance_criteria?: string|null
     * }  $data
     */
    public function create(Project $project, array $data, User $actor, Request $request): ExecutionDeliverable
    {
        $this->guardEditable($project);

        $code = mb_strtoupper(trim($data['code']));
        $exists = ExecutionDeliverable::query()
            ->where('project_id', (string) $project->getKey())
            ->where('code', $code)
            ->exists();

        if ($exists) {
            throw new DomainException("Ya existe un entregable con el código {$code}.");
        }

        $deliverable = ExecutionDeliverable::create([
            'project_id' => (string) $project->getKey(),
            'code' => $code,
            'title' => trim($data['title']),
            'description' => isset($data['description']) ? trim((string) $data['description']) : null,
            'acceptance_criteria' => isset($data['acceptance_criteria']) ? trim((string) $data['acceptance_criteria']) : null,
            'status' => DeliverableAcceptanceStatus::EnTrabajo,
            'review_history' => [],
        ]);

        $this->audit->record(
            action: 'execution_deliverable.created',
            entityType: 'execution_deliverable',
            entityId: (string) $deliverable->getKey(),
            actor: $actor,
            oldValues: null,
            newValues: $this->snapshot($deliverable),
            request: $request,
        );

        $this->syncExecutionDeliverablesFlag($project, $actor, $request);

        return $deliverable;
    }

    public function submitToClient(Project $project, ExecutionDeliverable $deliverable, string $clientName, User $actor, Request $request): ExecutionDeliverable
    {
        $this->guardEditable($project);
        $this->guardBelongs($project, $deliverable);

        if ($deliverable->status === DeliverableAcceptanceStatus::Aceptado) {
            throw new DomainException('El entregable ya fue aceptado formalmente por el cliente.');
        }

        $oldValues = $this->snapshot($deliverable);
        $now = now()->toIso8601String();
        $history = $deliverable->review_history ?? [];
        $history[] = [
            'action' => 'submitted',
            'actor_name' => $actor->name,
            'client_name' => trim($clientName),
            'comment' => 'Presentado al cliente para revisión y aceptación.',
            'recorded_at' => $now,
        ];

        $deliverable->status = DeliverableAcceptanceStatus::Presentado;
        $deliverable->submitted_at = $now;
        $deliverable->client_name = trim($clientName);
        $deliverable->review_history = $history;
        $deliverable->save();

        $this->audit->record(
            action: 'execution_deliverable.submitted',
            entityType: 'execution_deliverable',
            entityId: (string) $deliverable->getKey(),
            actor: $actor,
            oldValues: $oldValues,
            newValues: $this->snapshot($deliverable),
            request: $request,
        );

        $this->syncExecutionDeliverablesFlag($project, $actor, $request);

        return $deliverable;
    }

    public function decideClientAcceptance(
        Project $project,
        ExecutionDeliverable $deliverable,
        string $decision,
        string $clientName,
        ?string $comment,
        User $actor,
        Request $request,
    ): ExecutionDeliverable {
        $this->guardEditable($project);
        $this->guardBelongs($project, $deliverable);

        if ($deliverable->status !== DeliverableAcceptanceStatus::Presentado) {
            throw new DomainException('Solo se puede registrar aceptación o rechazo sobre un entregable presentado al cliente.');
        }

        $normalized = mb_strtolower(trim($decision));
        if (! in_array($normalized, ['aceptado', 'rechazado'], true)) {
            throw new DomainException('La decisión debe ser «aceptado» o «rechazado».');
        }

        $trimmedComment = trim((string) $comment);
        if ($normalized === 'rechazado' && $trimmedComment === '') {
            throw new DomainException('El rechazo de un entregable requiere un motivo explícito.');
        }

        $oldValues = $this->snapshot($deliverable);
        $now = now()->toIso8601String();
        $history = $deliverable->review_history ?? [];
        $history[] = [
            'action' => $normalized,
            'actor_name' => $actor->name,
            'client_name' => trim($clientName),
            'comment' => $trimmedComment !== '' ? $trimmedComment : 'Aceptado sin observaciones.',
            'recorded_at' => $now,
        ];

        if ($normalized === 'aceptado') {
            $deliverable->status = DeliverableAcceptanceStatus::Aceptado;
            $deliverable->accepted_at = $now;
            $deliverable->last_rejection_reason = null;
        } else {
            // Un entregable rechazado vuelve a trabajo conservando el motivo del rechazo
            $deliverable->status = DeliverableAcceptanceStatus::EnTrabajo;
            $deliverable->last_rejection_reason = $trimmedComment;
        }

        $deliverable->client_name = trim($clientName);
        $deliverable->review_history = $history;
        $deliverable->save();

        $this->audit->record(
            action: $normalized === 'aceptado' ? 'execution_deliverable.accepted' : 'execution_deliverable.rejected',
            entityType: 'execution_deliverable',
            entityId: (string) $deliverable->getKey(),
            actor: $actor,
            oldValues: $oldValues,
            newValues: $this->snapshot($deliverable),
            request: $request,
        );

        $this->syncExecutionDeliverablesFlag($project, $actor, $request);

        return $deliverable;
    }

    private function syncExecutionDeliverablesFlag(Project $project, User $actor, Request $request): void
    {
        if ($project->current_phase !== ProjectPhase::Ejecucion || $this->phaseEngine->pendingTransition($project) !== null) {
            return;
        }

        $all = $this->listForProject($project);
        $total = $all->count();
        $accepted = $all->where('status', DeliverableAcceptanceStatus::Aceptado)->count();
        $complete = $total > 0 && $accepted === $total;

        $note = $complete
            ? sprintf('%d/%d entregables construidos y aceptados por el cliente.', $accepted, $total)
            : sprintf('%d/%d entregables aceptados; los rechazados vuelven a trabajo.', $accepted, $total);

        $deliverables = $this->phaseEngine->deliverablesForPhase($project, ProjectPhase::Ejecucion);
        foreach ($deliverables as $item) {
            if (($item['code'] ?? null) === 'EJE-ENTREGABLES') {
                $this->phaseEngine->syncDeliverable($project, ProjectPhase::Ejecucion, 'EJE-ENTREGABLES', $complete, $note, $actor, $request);

                return;
            }
        }
    }

    private function guardEditable(Project $project): void
    {
        if ($project->status === ProjectStatus::Cerrado) {
            throw new DomainException('No se pueden modificar entregables en un proyecto cerrado.');
        }

        if (! in_array($project->current_phase, [ProjectPhase::Ejecucion, ProjectPhase::SeguimientoControl], true)) {
            throw new DomainException('La gestión de entregables operativos opera en Ejecución o Seguimiento y control.');
        }
    }

    private function guardBelongs(Project $project, ExecutionDeliverable $deliverable): void
    {
        if ((string) $deliverable->project_id !== (string) $project->getKey()) {
            throw new DomainException('El entregable no pertenece al proyecto indicado.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(ExecutionDeliverable $deliverable): array
    {
        return [
            'project_id' => $deliverable->project_id,
            'code' => $deliverable->code,
            'status' => $deliverable->status->value,
            'client_name' => $deliverable->client_name,
            'last_rejection_reason' => $deliverable->last_rejection_reason,
        ];
    }
}
