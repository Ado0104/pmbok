<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use DomainException;
use Illuminate\Http\Request;

class PhaseEngineService
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly PortfolioService $portfolio,
    ) {}

    public function ensureInitialized(Project $project): Project
    {
        if (is_array($project->phases) && $project->phases !== []) {
            return $project;
        }

        $project->phases = $this->portfolio->buildInitialPhases();
        $project->phase_transitions = $project->phase_transitions ?? [];
        $project->save();

        return $project;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function deliverablesForPhase(Project $project, ?ProjectPhase $phase = null): array
    {
        $this->ensureInitialized($project);
        $phaseKey = ($phase ?? $project->current_phase)->value;

        /** @var list<array<string, mixed>> $deliverables */
        $deliverables = $project->phases[$phaseKey]['deliverables'] ?? [];

        return $deliverables;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function pendingRequiredDeliverables(Project $project, ?ProjectPhase $phase = null): array
    {
        $deliverables = $this->deliverablesForPhase($project, $phase);

        return array_values(array_filter(
            $deliverables,
            static fn (array $item): bool => (bool) ($item['required'] ?? false) && ! (bool) ($item['completed'] ?? false),
        ));
    }

    /**
     * @return array<string, mixed>|null
     */
    public function pendingTransition(Project $project): ?array
    {
        $this->ensureInitialized($project);
        $phaseKey = $project->current_phase->value;

        $pending = $project->phases[$phaseKey]['pending_transition'] ?? null;

        return is_array($pending) ? $pending : null;
    }

    public function canRequestTransition(Project $project): bool
    {
        if ($project->status === ProjectStatus::Cerrado) {
            return false;
        }

        if ($this->pendingTransition($project) !== null) {
            return false;
        }

        return $this->pendingRequiredDeliverables($project) === [];
    }

    public function toggleDeliverable(
        Project $project,
        string $deliverableCode,
        bool $completed,
        ?string $evidenceNote,
        User $actor,
        Request $request,
    ): Project {
        return $this->updatePhaseDeliverable(
            $project,
            $project->current_phase,
            $deliverableCode,
            $completed,
            $evidenceNote,
            $actor,
            $request,
        );
    }

    public function syncDeliverable(
        Project $project,
        ProjectPhase $phase,
        string $deliverableCode,
        bool $completed,
        ?string $evidenceNote,
        User $actor,
        Request $request,
    ): Project {
        return $this->updatePhaseDeliverable(
            $project,
            $phase,
            $deliverableCode,
            $completed,
            $evidenceNote,
            $actor,
            $request,
        );
    }

    private function updatePhaseDeliverable(
        Project $project,
        ProjectPhase $phase,
        string $deliverableCode,
        bool $completed,
        ?string $evidenceNote,
        User $actor,
        Request $request,
    ): Project {
        $this->ensureInitialized($project);

        if ($project->status === ProjectStatus::Cerrado) {
            throw new DomainException('No se pueden modificar entregables de un proyecto cerrado.');
        }

        if ($this->pendingTransition($project) !== null) {
            throw new DomainException('Existe una solicitud de paso pendiente de aprobación; no puedes modificar entregables ahora.');
        }

        $phaseKey = $phase->value;
        $phases = $project->phases ?? [];
        $deliverables = $phases[$phaseKey]['deliverables'] ?? [];
        $normalizedCode = mb_strtoupper(trim($deliverableCode));

        $found = false;
        $oldState = null;
        $newState = null;

        foreach ($deliverables as $index => $item) {
            if (mb_strtoupper((string) ($item['code'] ?? '')) !== $normalizedCode) {
                continue;
            }

            $found = true;
            $oldState = [
                'code' => $normalizedCode,
                'completed' => (bool) ($item['completed'] ?? false),
                'evidence_note' => $item['evidence_note'] ?? null,
            ];

            $deliverables[$index]['completed'] = $completed;
            $deliverables[$index]['completed_at'] = $completed ? now('UTC')->toIso8601String() : null;
            $deliverables[$index]['completed_by_id'] = $completed ? (string) $actor->getKey() : null;
            $deliverables[$index]['evidence_note'] = $evidenceNote !== null && trim($evidenceNote) !== '' ? trim($evidenceNote) : null;

            $newState = [
                'code' => $normalizedCode,
                'completed' => $completed,
                'evidence_note' => $deliverables[$index]['evidence_note'],
            ];
            break;
        }

        if (! $found) {
            throw new DomainException("El entregable '{$normalizedCode}' no existe en la fase {$phase->label()}.");
        }

        $phases[$phaseKey]['deliverables'] = $deliverables;
        $project->phases = $phases;
        $project->save();

        $this->audit->record(
            action: 'project.deliverable_updated',
            entityType: 'project',
            entityId: (string) $project->getKey(),
            actor: $actor,
            oldValues: $oldState,
            newValues: $newState,
            request: $request,
        );

        return $project;
    }

    public function requestTransition(
        Project $project,
        string $comment,
        User $actor,
        Request $request,
        ?string $targetPhase = null,
    ): Project {
        $this->ensureInitialized($project);

        if ($project->status === ProjectStatus::Cerrado) {
            throw new DomainException('El proyecto ya se encuentra cerrado.');
        }

        $currentPhase = $project->current_phase;
        $nextPhase = $currentPhase->next();
        $expectedTarget = $nextPhase !== null ? $nextPhase->value : 'cerrado';

        if ($targetPhase !== null && $targetPhase !== '' && $targetPhase !== $expectedTarget) {
            throw new DomainException('No se permite saltar fases ni retroceder sin autorización PMO.');
        }

        if ($this->pendingTransition($project) !== null) {
            throw new DomainException('Ya existe una solicitud de paso pendiente para esta fase.');
        }

        $pending = $this->pendingRequiredDeliverables($project);
        if ($pending !== []) {
            $titles = array_map(static fn (array $item): string => (string) $item['title'], $pending);

            throw new DomainException('Faltan entregables obligatorios para avanzar: '.implode(', ', $titles).'.');
        }

        $cleanComment = trim($comment);
        $transitionRequest = [
            'from_phase' => $currentPhase->value,
            'to_phase' => $expectedTarget,
            'requested_by_id' => (string) $actor->getKey(),
            'requested_by_name' => $actor->name,
            'requested_at' => now('UTC')->toIso8601String(),
            'comment' => $cleanComment !== '' ? $cleanComment : 'Solicitud de avance de fase.',
        ];

        $phases = $project->phases ?? [];
        $phases[$currentPhase->value]['pending_transition'] = $transitionRequest;
        $project->phases = $phases;
        $project->save();

        $this->audit->record(
            action: 'project.phase_requested',
            entityType: 'project',
            entityId: (string) $project->getKey(),
            actor: $actor,
            oldValues: ['current_phase' => $currentPhase->value],
            newValues: $transitionRequest,
            request: $request,
        );

        return $project;
    }

    public function approveTransition(Project $project, string $comment, User $actor, Request $request): Project
    {
        $this->ensureInitialized($project);
        $pending = $this->pendingTransition($project);

        if ($pending === null) {
            throw new DomainException('No hay ninguna solicitud de paso pendiente por aprobar.');
        }

        if ($this->pendingRequiredDeliverables($project) !== []) {
            throw new DomainException('Existen entregables obligatorios sin completar en la fase actual.');
        }

        $fromPhase = $project->current_phase;
        $nextPhase = $fromPhase->next();
        $cleanComment = trim($comment);

        $phases = $project->phases ?? [];
        $phases[$fromPhase->value]['pending_transition'] = null;
        $project->phases = $phases;

        $oldValues = [
            'current_phase' => $fromPhase->value,
            'status' => $project->status->value,
        ];

        if ($nextPhase !== null) {
            $project->current_phase = $nextPhase;
            $toLabel = $nextPhase->value;
        } else {
            $project->status = ProjectStatus::Cerrado;
            $toLabel = 'cerrado';
        }

        $transitions = $project->phase_transitions ?? [];
        $transitions[] = [
            'from_phase' => $fromPhase->value,
            'to_phase' => $toLabel,
            'action' => 'approved',
            'decided_by_id' => (string) $actor->getKey(),
            'decided_by_name' => $actor->name,
            'decided_at' => now('UTC')->toIso8601String(),
            'comment' => $cleanComment !== '' ? $cleanComment : 'Paso de fase aprobado.',
        ];
        $project->phase_transitions = $transitions;
        $project->save();

        $this->audit->record(
            action: 'project.phase_approved',
            entityType: 'project',
            entityId: (string) $project->getKey(),
            actor: $actor,
            oldValues: $oldValues,
            newValues: [
                'current_phase' => $project->current_phase->value,
                'status' => $project->status->value,
                'comment' => $cleanComment,
            ],
            request: $request,
        );

        return $project;
    }

    public function rejectTransition(Project $project, string $comment, User $actor, Request $request): Project
    {
        $this->ensureInitialized($project);
        $pending = $this->pendingTransition($project);

        if ($pending === null) {
            throw new DomainException('No hay ninguna solicitud de paso pendiente por rechazar.');
        }

        $cleanComment = trim($comment);
        if ($cleanComment === '') {
            throw new DomainException('Debes indicar un comentario para rechazar el paso de fase.');
        }

        $fromPhase = $project->current_phase;
        $phases = $project->phases ?? [];
        $phases[$fromPhase->value]['pending_transition'] = null;
        $project->phases = $phases;

        $transitions = $project->phase_transitions ?? [];
        $transitions[] = [
            'from_phase' => $fromPhase->value,
            'to_phase' => (string) ($pending['to_phase'] ?? ''),
            'action' => 'rejected',
            'decided_by_id' => (string) $actor->getKey(),
            'decided_by_name' => $actor->name,
            'decided_at' => now('UTC')->toIso8601String(),
            'comment' => $cleanComment,
        ];
        $project->phase_transitions = $transitions;
        $project->save();

        $this->audit->record(
            action: 'project.phase_rejected',
            entityType: 'project',
            entityId: (string) $project->getKey(),
            actor: $actor,
            oldValues: ['pending_transition' => $pending],
            newValues: ['rejected' => true, 'comment' => $cleanComment],
            request: $request,
        );

        return $project;
    }

    public function reopenPreviousPhase(Project $project, string $comment, User $actor, Request $request): Project
    {
        $this->ensureInitialized($project);
        $previous = $project->current_phase->previous();

        if ($previous === null) {
            throw new DomainException('El proyecto ya está en la fase inicial; no hay fase anterior.');
        }

        $cleanComment = trim($comment);
        if ($cleanComment === '') {
            throw new DomainException('Debes registrar un motivo para reabrir la fase anterior.');
        }

        $fromPhase = $project->current_phase;
        $oldValues = [
            'current_phase' => $fromPhase->value,
            'status' => $project->status->value,
        ];

        $phases = $project->phases ?? [];
        $phases[$fromPhase->value]['pending_transition'] = null;
        $project->phases = $phases;
        $project->current_phase = $previous;

        if ($project->status === ProjectStatus::Cerrado) {
            $project->status = ProjectStatus::Activo;
        }

        $transitions = $project->phase_transitions ?? [];
        $transitions[] = [
            'from_phase' => $fromPhase->value,
            'to_phase' => $previous->value,
            'action' => 'reopened',
            'decided_by_id' => (string) $actor->getKey(),
            'decided_by_name' => $actor->name,
            'decided_at' => now('UTC')->toIso8601String(),
            'comment' => $cleanComment,
        ];
        $project->phase_transitions = $transitions;
        $project->save();

        $this->audit->record(
            action: 'project.phase_reopened',
            entityType: 'project',
            entityId: (string) $project->getKey(),
            actor: $actor,
            oldValues: $oldValues,
            newValues: [
                'current_phase' => $project->current_phase->value,
                'status' => $project->status->value,
                'comment' => $cleanComment,
            ],
            request: $request,
        );

        return $project;
    }
}
