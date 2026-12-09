<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\BaselineStatus;
use App\Enums\ChangeRequestStatus;
use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Models\BaselineVersion;
use App\Models\ChangeRequest;
use App\Models\LessonLearned;
use App\Models\Project;
use App\Models\ProjectPlan;
use App\Models\User;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

class ChangeRequestService
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly PhaseEngineService $phaseEngine,
        private readonly PlanningService $planningService,
    ) {}

    /**
     * @return Collection<int, ChangeRequest>
     */
    public function listForProject(Project $project): Collection
    {
        return ChangeRequest::query()
            ->where('project_id', (string) $project->getKey())
            ->orderByDesc('created_at')
            ->get();
    }

    public function pendingCount(Project $project): int
    {
        return ChangeRequest::query()
            ->where('project_id', (string) $project->getKey())
            ->where('status', ChangeRequestStatus::Pendiente->value)
            ->count();
    }

    /**
     * @param  array{
     *     code: string,
     *     title: string,
     *     description: string,
     *     justification: string,
     *     impact_scope: string,
     *     impact_schedule_days: int|string,
     *     impact_cost: float|int|string
     * }  $data
     */
    public function create(Project $project, array $data, User $actor, Request $request): ChangeRequest
    {
        $this->guardControlPhase($project);

        $code = mb_strtoupper(trim($data['code']));
        $exists = ChangeRequest::query()
            ->where('project_id', (string) $project->getKey())
            ->where('code', $code)
            ->exists();

        if ($exists) {
            throw new DomainException("Ya existe una solicitud de cambio con el código {$code} en este proyecto.");
        }

        $cr = ChangeRequest::create([
            'project_id' => (string) $project->getKey(),
            'code' => $code,
            'title' => trim($data['title']),
            'description' => trim($data['description']),
            'justification' => trim($data['justification']),
            'impact_scope' => trim($data['impact_scope']),
            'impact_schedule_days' => (int) $data['impact_schedule_days'],
            'impact_cost' => round((float) $data['impact_cost'], 2),
            'status' => ChangeRequestStatus::Pendiente,
            'requested_by_id' => (string) $actor->getKey(),
            'requested_by_name' => $actor->name,
        ]);

        $this->audit->record(
            action: 'change_request.created',
            entityType: 'change_request',
            entityId: (string) $cr->getKey(),
            actor: $actor,
            oldValues: null,
            newValues: $this->snapshot($cr),
            request: $request,
        );

        $this->syncControlDeliverable($project, $actor, $request);

        return $cr;
    }

    public function approve(Project $project, ChangeRequest $cr, ?string $comment, User $approver, Request $request): ChangeRequest
    {
        $this->guardControlPhase($project);
        $this->guardBelongs($project, $cr);

        if ($cr->status !== ChangeRequestStatus::Pendiente) {
            throw new DomainException('Solo se pueden aprobar solicitudes de cambio en estado pendiente.');
        }

        $oldCr = $this->snapshot($cr);
        $decidedAt = now()->toIso8601String();

        $plan = $this->planningService->forProject($project) ?? new ProjectPlan([
            'project_id' => (string) $project->getKey(),
            'scope_items' => [],
            'schedule_activities' => [],
            'budget_items' => [
                ['code' => 'PRE-BASE', 'category' => 'Presupuesto Base', 'description' => 'Presupuesto preliminar inicial', 'planned_amount' => (float) ($project->budget_preliminary ?? 0.0)],
            ],
            'baseline_status' => BaselineStatus::Aprobada,
            'current_baseline_version' => 1,
        ]);

        $nextVersion = max(1, (int) $plan->current_baseline_version) + 1;

        if ($cr->impact_cost != 0.0) {
            $budgetItems = $plan->budget_items ?? [];
            $budgetItems[] = [
                'code' => 'SC-'.$cr->code,
                'category' => 'Solicitud de cambio aprobada',
                'description' => $cr->title,
                'planned_amount' => round($cr->impact_cost, 2),
            ];
            $plan->budget_items = $budgetItems;
        }

        if ($cr->impact_scope !== '') {
            $scopeItems = $plan->scope_items ?? [];
            $scopeItems[] = [
                'code' => 'SC-'.$cr->code,
                'title' => 'Cambio aprobado: '.$cr->title,
                'type' => 'story',
                'parent_code' => null,
                'description' => $cr->impact_scope,
                'acceptance_criteria' => $cr->justification,
                'estimated_hours' => 0.0,
                'planned_cost' => max(0.0, round($cr->impact_cost, 2)),
            ];
            $plan->scope_items = $scopeItems;
        }

        $plan->baseline_status = BaselineStatus::Aprobada;
        $plan->current_baseline_version = $nextVersion;
        $plan->baseline_approved_at = $decidedAt;
        $plan->baseline_approved_by_id = (string) $approver->getKey();
        $plan->baseline_approval_comment = "Actualización por {$cr->code}: ".($comment ?: $cr->title);
        $plan->save();

        $timeline = $this->planningService->buildGanttTimeline($plan);

        BaselineVersion::create([
            'project_id' => (string) $project->getKey(),
            'version' => $nextVersion,
            'reason' => "Solicitud de cambio {$cr->code}: {$cr->title}",
            'approved_by_id' => (string) $approver->getKey(),
            'approved_at' => $decidedAt,
            'change_request_id' => (string) $cr->getKey(),
            'scope_snapshot' => [
                'development_approach' => $plan->development_approach?->value,
                'items' => $plan->scope_items ?? [],
            ],
            'schedule_snapshot' => [
                'start_date' => $timeline['min_date'],
                'end_date' => $timeline['max_date'],
                'total_days' => $timeline['total_days'] + max(0, $cr->impact_schedule_days),
                'schedule_impact_days' => $cr->impact_schedule_days,
                'activities' => $plan->schedule_activities ?? [],
            ],
            'cost_snapshot' => [
                'items' => $plan->budget_items ?? [],
                'total_bac' => $plan->totalBudgetAtCompletion(),
            ],
        ]);

        $cr->status = ChangeRequestStatus::Aprobada;
        $cr->decided_by_id = (string) $approver->getKey();
        $cr->decided_by_name = $approver->name;
        $cr->decided_at = $decidedAt;
        $cr->decision_comment = $comment !== null && trim($comment) !== '' ? trim($comment) : 'Aprobada por PMO y aplicada a nueva versión de línea base.';
        $cr->resulting_baseline_version = $nextVersion;
        $cr->save();

        $this->audit->record(
            action: 'change_request.approved',
            entityType: 'change_request',
            entityId: (string) $cr->getKey(),
            actor: $approver,
            oldValues: $oldCr,
            newValues: $this->snapshot($cr),
            request: $request,
        );

        $this->syncControlDeliverable($project, $approver, $request);

        return $cr;
    }

    public function reject(Project $project, ChangeRequest $cr, string $comment, User $approver, Request $request): ChangeRequest
    {
        $this->guardControlPhase($project);
        $this->guardBelongs($project, $cr);

        if ($cr->status !== ChangeRequestStatus::Pendiente) {
            throw new DomainException('Solo se pueden rechazar solicitudes de cambio en estado pendiente.');
        }

        if (trim($comment) === '') {
            throw new DomainException('Debes indicar el motivo del rechazo de la solicitud de cambio.');
        }

        $oldCr = $this->snapshot($cr);
        $cr->status = ChangeRequestStatus::Rechazada;
        $cr->decided_by_id = (string) $approver->getKey();
        $cr->decided_by_name = $approver->name;
        $cr->decided_at = now()->toIso8601String();
        $cr->decision_comment = trim($comment);
        $cr->save();

        $this->audit->record(
            action: 'change_request.rejected',
            entityType: 'change_request',
            entityId: (string) $cr->getKey(),
            actor: $approver,
            oldValues: $oldCr,
            newValues: $this->snapshot($cr),
            request: $request,
        );

        $this->syncControlDeliverable($project, $approver, $request);

        return $cr;
    }

    public function syncControlDeliverable(Project $project, User $actor, Request $request): void
    {
        if ($project->current_phase !== ProjectPhase::SeguimientoControl || $this->phaseEngine->pendingTransition($project) !== null) {
            return;
        }

        $pending = $this->pendingCount($project);
        $hasLessons = LessonLearned::query()->where('project_id', (string) $project->getKey())->exists();
        $complete = $pending === 0 && $hasLessons;

        $note = $complete
            ? 'Sin solicitudes de cambio pendientes; lecciones aprendidas y riesgos actualizados.'
            : ($pending > 0 ? "Existen {$pending} solicitudes de cambio pendientes de resolución." : 'Pendiente registrar al menos una lección aprendida en curso.');

        $deliverables = $this->phaseEngine->deliverablesForPhase($project, ProjectPhase::SeguimientoControl);
        foreach ($deliverables as $item) {
            if (($item['code'] ?? null) === 'SEG-RIESGOS-CAMBIOS') {
                $this->phaseEngine->syncDeliverable($project, ProjectPhase::SeguimientoControl, 'SEG-RIESGOS-CAMBIOS', $complete, $note, $actor, $request);

                return;
            }
        }
    }

    private function guardControlPhase(Project $project): void
    {
        if ($project->status === ProjectStatus::Cerrado) {
            throw new DomainException('No se permiten solicitudes de cambio en un proyecto cerrado.');
        }

        if (! in_array($project->current_phase, [ProjectPhase::Ejecucion, ProjectPhase::SeguimientoControl], true)) {
            throw new DomainException('El control de cambios opera en Ejecución o Seguimiento y control.');
        }
    }

    private function guardBelongs(Project $project, ChangeRequest $cr): void
    {
        if ((string) $cr->project_id !== (string) $project->getKey()) {
            throw new DomainException('La solicitud de cambio no pertenece al proyecto indicado.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(ChangeRequest $cr): array
    {
        return [
            'project_id' => $cr->project_id,
            'code' => $cr->code,
            'status' => $cr->status->value,
            'impact_cost' => $cr->impact_cost,
            'impact_schedule_days' => $cr->impact_schedule_days,
            'resulting_baseline_version' => $cr->resulting_baseline_version,
        ];
    }
}
