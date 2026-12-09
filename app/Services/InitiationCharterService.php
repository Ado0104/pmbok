<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CharterStatus;
use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\ProjectCharter;
use App\Models\User;
use DomainException;
use Illuminate\Http\Request;

class InitiationCharterService
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly PhaseEngineService $phaseEngine,
    ) {}

    public function forProject(Project $project): ?ProjectCharter
    {
        /** @var ProjectCharter|null $charter */
        $charter = ProjectCharter::query()
            ->where('project_id', (string) $project->getKey())
            ->first();

        return $charter;
    }

    /**
     * @param  array{
     *     objective: string,
     *     business_justification: string,
     *     high_level_scope: string,
     *     preliminary_budget: float|int|string,
     *     preliminary_start_date: string,
     *     preliminary_end_date: string,
     *     sponsor_name: string,
     *     assumptions?: string|null,
     *     constraints?: string|null
     * }  $data
     */
    public function save(Project $project, array $data, User $actor, Request $request): ProjectCharter
    {
        $this->guardEditableInInitiation($project);

        $existing = $this->forProject($project);
        $wasApproved = $existing !== null && $existing->status === CharterStatus::Aprobada;

        $oldValues = $existing !== null ? $this->snapshot($existing) : null;

        $payload = [
            'project_id' => (string) $project->getKey(),
            'objective' => trim($data['objective']),
            'business_justification' => trim($data['business_justification']),
            'high_level_scope' => trim($data['high_level_scope']),
            'preliminary_budget' => (float) $data['preliminary_budget'],
            'preliminary_start_date' => $data['preliminary_start_date'],
            'preliminary_end_date' => $data['preliminary_end_date'],
            'sponsor_name' => trim($data['sponsor_name']),
            'assumptions' => isset($data['assumptions']) ? trim((string) $data['assumptions']) : null,
            'constraints' => isset($data['constraints']) ? trim((string) $data['constraints']) : null,
            'status' => CharterStatus::Borrador,
            'approved_by_sponsor_name' => null,
            'approved_at' => null,
            'approval_comment' => null,
            'recorded_by_id' => null,
        ];

        if ($existing === null) {
            $charter = ProjectCharter::create($payload);
            $action = 'charter.created';
        } else {
            $existing->fill($payload);
            $existing->save();
            $charter = $existing;
            $action = 'charter.updated';
        }

        $project->sponsor_name = $charter->sponsor_name;
        $project->save();

        $this->audit->record(
            action: $action,
            entityType: 'project_charter',
            entityId: (string) $charter->getKey(),
            actor: $actor,
            oldValues: $oldValues,
            newValues: $this->snapshot($charter),
            request: $request,
        );

        $this->syncDeliverableIfPresent(
            $project,
            'INI-ACTA',
            true,
            'Acta de constitución elaborada y registrada.',
            $actor,
            $request,
        );

        if ($wasApproved) {
            $this->syncDeliverableIfPresent(
                $project,
                'INI-SPONSOR',
                false,
                'El acta fue modificada; requiere nueva aprobación del sponsor.',
                $actor,
                $request,
            );
        }

        return $charter;
    }

    /**
     * @param  array{
     *     approved_by_sponsor_name: string,
     *     approved_at: string,
     *     approval_comment: string
     * }  $data
     */
    public function approveBySponsor(Project $project, array $data, User $actor, Request $request): ProjectCharter
    {
        $this->guardEditableInInitiation($project);

        $charter = $this->forProject($project);
        if ($charter === null) {
            throw new DomainException('Debes elaborar y guardar el Acta de Constitución antes de registrar la aprobación del sponsor.');
        }

        $oldValues = $this->snapshot($charter);

        $charter->status = CharterStatus::Aprobada;
        $charter->approved_by_sponsor_name = trim($data['approved_by_sponsor_name']);
        $charter->approved_at = $data['approved_at'];
        $charter->approval_comment = trim($data['approval_comment']);
        $charter->recorded_by_id = (string) $actor->getKey();
        $charter->save();

        $this->audit->record(
            action: 'charter.sponsor_approved',
            entityType: 'project_charter',
            entityId: (string) $charter->getKey(),
            actor: $actor,
            oldValues: $oldValues,
            newValues: $this->snapshot($charter),
            request: $request,
        );

        $this->syncDeliverableIfPresent(
            $project,
            'INI-SPONSOR',
            true,
            "Aprobada por {$charter->approved_by_sponsor_name} ({$charter->approved_at}).",
            $actor,
            $request,
        );

        return $charter;
    }

    private function guardEditableInInitiation(Project $project): void
    {
        if ($project->status === ProjectStatus::Cerrado) {
            throw new DomainException('El proyecto está cerrado y no admite cambios en Inicio.');
        }

        if ($project->current_phase !== ProjectPhase::Inicio) {
            throw new DomainException('Solo se puede editar el Acta de Constitución mientras el proyecto está en fase de Inicio.');
        }

        if ($this->phaseEngine->pendingTransition($project) !== null) {
            throw new DomainException('Existe una solicitud de paso de fase pendiente de aprobación PMO.');
        }
    }

    private function syncDeliverableIfPresent(
        Project $project,
        string $code,
        bool $completed,
        ?string $note,
        User $actor,
        Request $request,
    ): void {
        try {
            $this->phaseEngine->syncDeliverable($project, ProjectPhase::Inicio, $code, $completed, $note, $actor, $request);
        } catch (DomainException) {
            // Si la plantilla personalizada de la fase no contiene este código, no bloquea el guardado del acta.
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(ProjectCharter $charter): array
    {
        return [
            'objective' => $charter->objective,
            'business_justification' => $charter->business_justification,
            'high_level_scope' => $charter->high_level_scope,
            'preliminary_budget' => $charter->preliminary_budget,
            'preliminary_start_date' => $charter->preliminary_start_date,
            'preliminary_end_date' => $charter->preliminary_end_date,
            'sponsor_name' => $charter->sponsor_name,
            'status' => $charter->status->value,
            'approved_by_sponsor_name' => $charter->approved_by_sponsor_name,
            'approved_at' => $charter->approved_at,
        ];
    }
}
