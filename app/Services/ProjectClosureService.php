<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ChangeRequestStatus;
use App\Enums\DeliverableAcceptanceStatus;
use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Models\BaselineVersion;
use App\Models\ChangeRequest;
use App\Models\ExecutionDeliverable;
use App\Models\LessonLearned;
use App\Models\Project;
use App\Models\ProjectClosure;
use App\Models\User;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

class ProjectClosureService
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly PhaseEngineService $phaseEngine,
    ) {}

    public function forProject(Project $project): ?ProjectClosure
    {
        /** @var ProjectClosure|null $closure */
        $closure = ProjectClosure::query()
            ->where('project_id', (string) $project->getKey())
            ->first();

        return $closure;
    }

    /**
     * Evalúa si el proyecto cumple las precondiciones para cierre formal.
     *
     * @return array{
     *     ready: bool,
     *     pending_deliverables: int,
     *     pending_changes: int,
     *     blockers: list<string>
     * }
     */
    public function validateReadiness(Project $project): array
    {
        $pendingDeliverables = ExecutionDeliverable::query()
            ->where('project_id', (string) $project->getKey())
            ->where('status', '!=', DeliverableAcceptanceStatus::Aceptado->value)
            ->count();

        $pendingChanges = ChangeRequest::query()
            ->where('project_id', (string) $project->getKey())
            ->where('status', ChangeRequestStatus::Pendiente->value)
            ->count();

        $blockers = [];
        if ($pendingDeliverables > 0) {
            $blockers[] = "Existen {$pendingDeliverables} entregables operativos sin aceptación formal del cliente.";
        }
        if ($pendingChanges > 0) {
            $blockers[] = "Existen {$pendingChanges} solicitudes de cambio pendientes de decisión.";
        }

        return [
            'ready' => $blockers === [],
            'pending_deliverables' => $pendingDeliverables,
            'pending_changes' => $pendingChanges,
            'blockers' => $blockers,
        ];
    }

    /**
     * @param  array{
     *     executive_summary: string,
     *     scope_comparison: string,
     *     schedule_comparison: string,
     *     cost_comparison: string,
     *     quality_comparison: string,
     *     client_satisfaction_score: int|string,
     *     lessons_consolidated: string
     * }  $data
     */
    public function saveFinalReport(Project $project, array $data, User $actor, Request $request): ProjectClosure
    {
        if ($project->status === ProjectStatus::Cerrado) {
            throw new DomainException('El proyecto ya está cerrado en modo solo lectura.');
        }

        if ($project->current_phase !== ProjectPhase::Cierre) {
            throw new DomainException('El informe final de cierre solo puede editarse en la fase de Cierre.');
        }

        $existing = $this->forProject($project);
        $oldValues = $existing !== null ? $this->snapshot($existing) : null;

        $payload = [
            'project_id' => (string) $project->getKey(),
            'executive_summary' => trim($data['executive_summary']),
            'scope_comparison' => trim($data['scope_comparison']),
            'schedule_comparison' => trim($data['schedule_comparison']),
            'cost_comparison' => trim($data['cost_comparison']),
            'quality_comparison' => trim($data['quality_comparison']),
            'client_satisfaction_score' => max(1, min(5, (int) $data['client_satisfaction_score'])),
            'lessons_consolidated' => trim($data['lessons_consolidated']),
            'status' => 'borrador',
        ];

        if ($existing === null) {
            $closure = ProjectClosure::create($payload);
            $action = 'closure.report_created';
        } else {
            $existing->fill($payload);
            $existing->save();
            $closure = $existing;
            $action = 'closure.report_updated';
        }

        $this->audit->record(
            action: $action,
            entityType: 'project_closure',
            entityId: (string) $closure->getKey(),
            actor: $actor,
            oldValues: $oldValues,
            newValues: $this->snapshot($closure),
            request: $request,
        );

        $this->syncClosureDeliverables($project, $actor, $request);

        return $closure;
    }

    public function approveAndArchive(Project $project, string $formalAcceptanceBy, User $approver, Request $request): ProjectClosure
    {
        if ($project->status === ProjectStatus::Cerrado) {
            throw new DomainException('El proyecto ya se encuentra cerrado y archivado.');
        }

        if ($project->current_phase !== ProjectPhase::Cierre) {
            throw new DomainException('Solo se puede aprobar el cierre formal en la fase de Cierre.');
        }

        $readiness = $this->validateReadiness($project);
        if (! $readiness['ready']) {
            throw new DomainException(implode(' ', $readiness['blockers']));
        }

        $closure = $this->forProject($project);
        if ($closure === null) {
            throw new DomainException('Debes registrar el informe final de cierre antes de aprobar el archivado.');
        }

        $oldValues = $this->snapshot($closure);
        $closedAt = now()->toIso8601String();

        $closure->formal_acceptance_by = trim($formalAcceptanceBy);
        $closure->status = 'cerrado';
        $closure->approved_by_id = (string) $approver->getKey();
        $closure->approved_by_name = $approver->name;
        $closure->closed_at = $closedAt;
        $closure->save();

        $this->syncDeliverable($project, 'CIE-ACEPTACION', true, 'Aceptación formal confirmada: '.$closure->formal_acceptance_by, $approver, $request);
        $this->syncDeliverable($project, 'CIE-INFORME-LECCIONES', true, 'Informe final y lecciones aprendidas archivadas.', $approver, $request);

        $oldProject = ['status' => $project->status->value];
        $project->status = ProjectStatus::Cerrado;
        $project->save();

        $this->audit->record(
            action: 'project.closed_archived',
            entityType: 'project',
            entityId: (string) $project->getKey(),
            actor: $approver,
            oldValues: $oldProject,
            newValues: [
                'status' => ProjectStatus::Cerrado->value,
                'formal_acceptance_by' => $closure->formal_acceptance_by,
                'closed_at' => $closedAt,
                'closure_snapshot' => $this->snapshot($closure),
                'previous_closure' => $oldValues,
            ],
            request: $request,
        );

        return $closure;
    }

    public function latestBaseline(Project $project): ?BaselineVersion
    {
        /** @var BaselineVersion|null $baseline */
        $baseline = BaselineVersion::query()
            ->where('project_id', (string) $project->getKey())
            ->orderByDesc('version')
            ->first();

        return $baseline;
    }

    /**
     * Repositorio compartido de lecciones aprendidas visibles para todos los proyectos.
     *
     * @return Collection<int, LessonLearned>
     */
    public function organizationalLessons(): Collection
    {
        return LessonLearned::query()
            ->with('project')
            ->orderByDesc('created_at')
            ->get();
    }

    private function syncClosureDeliverables(Project $project, User $actor, Request $request): void
    {
        if ($this->phaseEngine->pendingTransition($project) !== null) {
            return;
        }

        $readiness = $this->validateReadiness($project);
        $this->syncDeliverable(
            $project,
            'CIE-ACEPTACION',
            $readiness['ready'],
            $readiness['ready'] ? 'Todos los entregables aceptados y sin cambios pendientes.' : implode(' ', $readiness['blockers']),
            $actor,
            $request,
        );

        $this->syncDeliverable(
            $project,
            'CIE-INFORME-LECCIONES',
            $this->forProject($project) !== null,
            'Informe final comparado con líneas base y lecciones consolidadas registrado.',
            $actor,
            $request,
        );
    }

    private function syncDeliverable(Project $project, string $code, bool $completed, string $note, User $actor, Request $request): void
    {
        $deliverables = $this->phaseEngine->deliverablesForPhase($project, ProjectPhase::Cierre);
        foreach ($deliverables as $item) {
            if (($item['code'] ?? null) === $code) {
                $this->phaseEngine->syncDeliverable($project, ProjectPhase::Cierre, $code, $completed, $note, $actor, $request);

                return;
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(ProjectClosure $closure): array
    {
        return [
            'project_id' => $closure->project_id,
            'status' => $closure->status,
            'client_satisfaction_score' => $closure->client_satisfaction_score,
            'formal_acceptance_by' => $closure->formal_acceptance_by,
        ];
    }
}
