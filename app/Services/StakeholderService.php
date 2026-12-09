<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PowerInterestLevel;
use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Enums\StakeholderQuadrant;
use App\Models\Project;
use App\Models\Stakeholder;
use App\Models\User;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

class StakeholderService
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly PhaseEngineService $phaseEngine,
    ) {}

    /**
     * @return Collection<int, Stakeholder>
     */
    public function listForProject(Project $project): Collection
    {
        return Stakeholder::query()
            ->where('project_id', (string) $project->getKey())
            ->orderBy('name')
            ->get();
    }

    /**
     * Agrupa los interesados en los 4 cuadrantes de la matriz Poder/Interés.
     *
     * @return array<string, list<Stakeholder>>
     */
    public function matrixForProject(Project $project): array
    {
        $matrix = [];
        foreach (StakeholderQuadrant::cases() as $quadrant) {
            $matrix[$quadrant->value] = [];
        }

        foreach ($this->listForProject($project) as $stakeholder) {
            $matrix[$stakeholder->quadrant()->value][] = $stakeholder;
        }

        return $matrix;
    }

    /**
     * @param  array{
     *     name: string,
     *     role: string,
     *     organization?: string|null,
     *     power_level: string,
     *     interest_level: string,
     *     engagement_strategy: string,
     *     contact_info?: string|null
     * }  $data
     */
    public function create(Project $project, array $data, User $actor, Request $request): Stakeholder
    {
        $this->guardEditableInInitiation($project);

        $stakeholder = Stakeholder::create([
            'project_id' => (string) $project->getKey(),
            'name' => trim($data['name']),
            'role' => trim($data['role']),
            'organization' => isset($data['organization']) ? trim((string) $data['organization']) : null,
            'power_level' => PowerInterestLevel::from($data['power_level']),
            'interest_level' => PowerInterestLevel::from($data['interest_level']),
            'engagement_strategy' => trim($data['engagement_strategy']),
            'contact_info' => isset($data['contact_info']) ? trim((string) $data['contact_info']) : null,
        ]);

        $this->audit->record(
            action: 'stakeholder.created',
            entityType: 'stakeholder',
            entityId: (string) $stakeholder->getKey(),
            actor: $actor,
            oldValues: null,
            newValues: $this->snapshot($stakeholder),
            request: $request,
        );

        $this->syncStakeholderDeliverable($project, $actor, $request);

        return $stakeholder;
    }

    /**
     * @param  array{
     *     name: string,
     *     role: string,
     *     organization?: string|null,
     *     power_level: string,
     *     interest_level: string,
     *     engagement_strategy: string,
     *     contact_info?: string|null
     * }  $data
     */
    public function update(Project $project, Stakeholder $stakeholder, array $data, User $actor, Request $request): Stakeholder
    {
        $this->guardEditableInInitiation($project);
        $this->guardBelongsToProject($project, $stakeholder);

        $oldValues = $this->snapshot($stakeholder);

        $stakeholder->name = trim($data['name']);
        $stakeholder->role = trim($data['role']);
        $stakeholder->organization = isset($data['organization']) ? trim((string) $data['organization']) : null;
        $stakeholder->power_level = PowerInterestLevel::from($data['power_level']);
        $stakeholder->interest_level = PowerInterestLevel::from($data['interest_level']);
        $stakeholder->engagement_strategy = trim($data['engagement_strategy']);
        $stakeholder->contact_info = isset($data['contact_info']) ? trim((string) $data['contact_info']) : null;
        $stakeholder->save();

        $this->audit->record(
            action: 'stakeholder.updated',
            entityType: 'stakeholder',
            entityId: (string) $stakeholder->getKey(),
            actor: $actor,
            oldValues: $oldValues,
            newValues: $this->snapshot($stakeholder),
            request: $request,
        );

        return $stakeholder;
    }

    public function delete(Project $project, Stakeholder $stakeholder, User $actor, Request $request): void
    {
        $this->guardEditableInInitiation($project);
        $this->guardBelongsToProject($project, $stakeholder);

        $oldValues = $this->snapshot($stakeholder);
        $stakeholderId = (string) $stakeholder->getKey();
        $stakeholder->delete();

        $this->audit->record(
            action: 'stakeholder.deleted',
            entityType: 'stakeholder',
            entityId: $stakeholderId,
            actor: $actor,
            oldValues: $oldValues,
            newValues: null,
            request: $request,
        );

        $this->syncStakeholderDeliverable($project, $actor, $request);
    }

    private function guardEditableInInitiation(Project $project): void
    {
        if ($project->status === ProjectStatus::Cerrado) {
            throw new DomainException('El proyecto está cerrado y no admite cambios en interesados.');
        }

        if ($project->current_phase !== ProjectPhase::Inicio) {
            throw new DomainException('Solo se pueden editar interesados desde Inicio mientras el proyecto está en esa fase.');
        }

        if ($this->phaseEngine->pendingTransition($project) !== null) {
            throw new DomainException('Existe una solicitud de paso de fase pendiente de aprobación PMO.');
        }
    }

    private function guardBelongsToProject(Project $project, Stakeholder $stakeholder): void
    {
        if ((string) $stakeholder->project_id !== (string) $project->getKey()) {
            throw new DomainException('El interesado no pertenece a este proyecto.');
        }
    }

    private function syncStakeholderDeliverable(Project $project, User $actor, Request $request): void
    {
        $count = Stakeholder::query()
            ->where('project_id', (string) $project->getKey())
            ->count();

        $completed = $count > 0;
        $note = $completed
            ? "{$count} interesado(s) registrado(s) en la matriz poder/interés."
            : 'Sin interesados registrados.';

        try {
            $this->phaseEngine->syncDeliverable($project, ProjectPhase::Inicio, 'INI-INTERESADOS', $completed, $note, $actor, $request);
        } catch (DomainException) {
            // Si la plantilla personalizada no usa este código, no bloquea la operación.
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(Stakeholder $stakeholder): array
    {
        return [
            'name' => $stakeholder->name,
            'role' => $stakeholder->role,
            'organization' => $stakeholder->organization,
            'power_level' => $stakeholder->power_level->value,
            'interest_level' => $stakeholder->interest_level->value,
            'engagement_strategy' => $stakeholder->engagement_strategy,
        ];
    }
}
