<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\IncidentOrigin;
use App\Enums\IncidentPriority;
use App\Enums\IncidentStatus;
use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\ProjectIncident;
use App\Models\User;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

class IncidentService
{
    public function __construct(
        private readonly AuditService $audit,
    ) {}

    /**
     * @return Collection<int, ProjectIncident>
     */
    public function listForProject(Project $project, ?string $statusFilter = null): Collection
    {
        $query = ProjectIncident::query()->where('project_id', (string) $project->getKey());

        if ($statusFilter !== null && $statusFilter !== '') {
            $query->where('status', $statusFilter);
        }

        return $query->orderByDesc('created_at')->orderBy('code')->get();
    }

    /**
     * @param  array{
     *     code: string,
     *     title: string,
     *     description?: string|null,
     *     priority: string,
     *     origin?: string|null,
     *     assignee_name: string
     * }  $data
     */
    public function create(Project $project, array $data, User $actor, Request $request): ProjectIncident
    {
        $this->guardEditable($project);

        $code = mb_strtoupper(trim($data['code']));
        $exists = ProjectIncident::query()
            ->where('project_id', (string) $project->getKey())
            ->where('code', $code)
            ->exists();

        if ($exists) {
            throw new DomainException("Ya existe un incidente con el código {$code} en este proyecto.");
        }

        $incident = ProjectIncident::create([
            'project_id' => (string) $project->getKey(),
            'code' => $code,
            'title' => trim($data['title']),
            'description' => isset($data['description']) ? trim((string) $data['description']) : null,
            'priority' => IncidentPriority::from($data['priority']),
            'origin' => ! empty($data['origin']) ? IncidentOrigin::from((string) $data['origin']) : IncidentOrigin::Interno,
            'status' => IncidentStatus::Abierto,
            'assignee_name' => trim($data['assignee_name']),
            'resolution' => null,
            'resolved_at' => null,
        ]);

        $this->audit->record(
            action: 'incident.created',
            entityType: 'project_incident',
            entityId: (string) $incident->getKey(),
            actor: $actor,
            oldValues: null,
            newValues: $this->snapshot($incident),
            request: $request,
        );

        return $incident;
    }

    /**
     * @param  array{
     *     status: string,
     *     priority?: string|null,
     *     assignee_name?: string|null,
     *     resolution?: string|null
     * }  $data
     */
    public function update(Project $project, ProjectIncident $incident, array $data, User $actor, Request $request): ProjectIncident
    {
        $this->guardEditable($project);
        if ((string) $incident->project_id !== (string) $project->getKey()) {
            throw new DomainException('El incidente no pertenece al proyecto indicado.');
        }

        $oldValues = $this->snapshot($incident);
        $status = IncidentStatus::from($data['status']);

        if (in_array($status, [IncidentStatus::Resuelto, IncidentStatus::Cerrado], true) && trim((string) ($data['resolution'] ?? '')) === '') {
            throw new DomainException('Debes documentar la resolución antes de resolver o cerrar un incidente.');
        }

        $incident->status = $status;
        if (! empty($data['priority'])) {
            $incident->priority = IncidentPriority::from((string) $data['priority']);
        }
        if (! empty($data['assignee_name'])) {
            $incident->assignee_name = trim((string) $data['assignee_name']);
        }
        if (isset($data['resolution'])) {
            $incident->resolution = trim((string) $data['resolution']) ?: null;
        }
        if (! $status->isOpen() && $incident->resolved_at === null) {
            $incident->resolved_at = now()->toIso8601String();
        }
        $incident->save();

        $this->audit->record(
            action: 'incident.updated',
            entityType: 'project_incident',
            entityId: (string) $incident->getKey(),
            actor: $actor,
            oldValues: $oldValues,
            newValues: $this->snapshot($incident),
            request: $request,
        );

        return $incident;
    }

    private function guardEditable(Project $project): void
    {
        if ($project->status === ProjectStatus::Cerrado) {
            throw new DomainException('No se pueden gestionar incidentes de un proyecto cerrado.');
        }

        if (! in_array($project->current_phase, [ProjectPhase::Ejecucion, ProjectPhase::SeguimientoControl], true)) {
            throw new DomainException('Los incidentes de ejecución solo se gestionan en Ejecución o Seguimiento y control.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(ProjectIncident $incident): array
    {
        return [
            'project_id' => $incident->project_id,
            'code' => $incident->code,
            'priority' => $incident->priority->value,
            'origin' => $incident->origin->value,
            'status' => $incident->status->value,
            'assignee_name' => $incident->assignee_name,
            'resolution' => $incident->resolution,
        ];
    }
}
