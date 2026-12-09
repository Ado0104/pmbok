<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Enums\RiskStatus;
use App\Models\Project;
use App\Models\ProjectRisk;
use App\Models\User;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

class RiskService
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly PlanningService $planningService,
    ) {}

    /**
     * @return Collection<int, ProjectRisk>
     */
    public function listForProject(Project $project): Collection
    {
        return ProjectRisk::query()
            ->where('project_id', (string) $project->getKey())
            ->orderByDesc('severity')
            ->orderBy('code')
            ->get();
    }

    /**
     * @param  array{
     *     code: string,
     *     title: string,
     *     description?: string|null,
     *     category: string,
     *     probability: int|string,
     *     impact: int|string,
     *     response_strategy: string,
     *     owner_name: string,
     *     triggers?: string|null,
     *     status?: string|null
     * }  $data
     */
    public function create(Project $project, array $data, User $actor, Request $request): ProjectRisk
    {
        $this->guardRiskEditable($project);

        $code = mb_strtoupper(trim($data['code']));
        $exists = ProjectRisk::query()
            ->where('project_id', (string) $project->getKey())
            ->where('code', $code)
            ->exists();

        if ($exists) {
            throw new DomainException("Ya existe un riesgo con el código {$code} en este proyecto.");
        }

        $probability = (int) $data['probability'];
        $impact = (int) $data['impact'];
        $severity = ProjectRisk::calculateSeverity($probability, $impact);
        $status = ! empty($data['status']) ? RiskStatus::from((string) $data['status']) : RiskStatus::Identificado;

        $risk = ProjectRisk::create([
            'project_id' => (string) $project->getKey(),
            'code' => $code,
            'title' => trim($data['title']),
            'description' => isset($data['description']) ? trim((string) $data['description']) : null,
            'category' => trim($data['category']),
            'probability' => $probability,
            'impact' => $impact,
            'severity' => $severity,
            'response_strategy' => trim($data['response_strategy']),
            'owner_name' => trim($data['owner_name']),
            'triggers' => isset($data['triggers']) ? trim((string) $data['triggers']) : null,
            'status' => $status,
        ]);

        $this->audit->record(
            action: 'risk.created',
            entityType: 'project_risk',
            entityId: (string) $risk->getKey(),
            actor: $actor,
            oldValues: null,
            newValues: $this->snapshot($risk),
            request: $request,
        );

        if ($project->current_phase === ProjectPhase::Planificacion) {
            $this->planningService->syncRaciRisksDeliverable($project, $actor, $request);
        }

        return $risk;
    }

    /**
     * @param  array{
     *     code: string,
     *     title: string,
     *     description?: string|null,
     *     category: string,
     *     probability: int|string,
     *     impact: int|string,
     *     response_strategy: string,
     *     owner_name: string,
     *     triggers?: string|null,
     *     status?: string|null
     * }  $data
     */
    public function update(Project $project, ProjectRisk $risk, array $data, User $actor, Request $request): ProjectRisk
    {
        $this->guardRiskEditable($project);
        $this->guardBelongsToProject($project, $risk);

        $code = mb_strtoupper(trim($data['code']));
        $duplicate = ProjectRisk::query()
            ->where('project_id', (string) $project->getKey())
            ->where('code', $code)
            ->where('_id', '!=', $risk->getKey())
            ->exists();

        if ($duplicate) {
            throw new DomainException("Ya existe otro riesgo con el código {$code} en este proyecto.");
        }

        $oldValues = $this->snapshot($risk);
        $probability = (int) $data['probability'];
        $impact = (int) $data['impact'];
        $status = ! empty($data['status']) ? RiskStatus::from((string) $data['status']) : $risk->status;

        $risk->fill([
            'code' => $code,
            'title' => trim($data['title']),
            'description' => isset($data['description']) ? trim((string) $data['description']) : null,
            'category' => trim($data['category']),
            'probability' => $probability,
            'impact' => $impact,
            'severity' => ProjectRisk::calculateSeverity($probability, $impact),
            'response_strategy' => trim($data['response_strategy']),
            'owner_name' => trim($data['owner_name']),
            'triggers' => isset($data['triggers']) ? trim((string) $data['triggers']) : null,
            'status' => $status,
        ]);
        $risk->save();

        $this->audit->record(
            action: 'risk.updated',
            entityType: 'project_risk',
            entityId: (string) $risk->getKey(),
            actor: $actor,
            oldValues: $oldValues,
            newValues: $this->snapshot($risk),
            request: $request,
        );

        return $risk;
    }

    public function delete(Project $project, ProjectRisk $risk, User $actor, Request $request): void
    {
        $this->guardRiskEditable($project);
        $this->guardBelongsToProject($project, $risk);

        $oldValues = $this->snapshot($risk);
        $riskId = (string) $risk->getKey();
        $risk->delete();

        $this->audit->record(
            action: 'risk.deleted',
            entityType: 'project_risk',
            entityId: $riskId,
            actor: $actor,
            oldValues: $oldValues,
            newValues: null,
            request: $request,
        );

        if ($project->current_phase === ProjectPhase::Planificacion) {
            $this->planningService->syncRaciRisksDeliverable($project, $actor, $request);
        }
    }

    private function guardRiskEditable(Project $project): void
    {
        if ($project->status === ProjectStatus::Cerrado) {
            throw new DomainException('No se pueden modificar riesgos de un proyecto cerrado.');
        }

        if (! in_array($project->current_phase, [
            ProjectPhase::Planificacion,
            ProjectPhase::Ejecucion,
            ProjectPhase::SeguimientoControl,
        ], true)) {
            throw new DomainException('La gestión de riesgos solo está habilitada desde Planificación hasta Seguimiento y control.');
        }
    }

    private function guardBelongsToProject(Project $project, ProjectRisk $risk): void
    {
        if ((string) $risk->project_id !== (string) $project->getKey()) {
            throw new DomainException('El riesgo no pertenece al proyecto indicado.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(ProjectRisk $risk): array
    {
        return [
            'project_id' => $risk->project_id,
            'code' => $risk->code,
            'title' => $risk->title,
            'category' => $risk->category,
            'probability' => $risk->probability,
            'impact' => $risk->impact,
            'severity' => $risk->severity,
            'response_strategy' => $risk->response_strategy,
            'owner_name' => $risk->owner_name,
            'status' => $risk->status->value,
        ];
    }
}
