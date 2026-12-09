<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\BaselineStatus;
use App\Enums\DevelopmentApproach;
use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Models\BaselineVersion;
use App\Models\Project;
use App\Models\ProjectPlan;
use App\Models\ProjectRisk;
use App\Models\User;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class PlanningService
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly PhaseEngineService $phaseEngine,
    ) {}

    public function forProject(Project $project): ?ProjectPlan
    {
        /** @var ProjectPlan|null $plan */
        $plan = ProjectPlan::query()
            ->where('project_id', (string) $project->getKey())
            ->first();

        return $plan;
    }

    /**
     * @return Collection<int, BaselineVersion>
     */
    public function baselineVersionsForProject(Project $project): Collection
    {
        return BaselineVersion::query()
            ->where('project_id', (string) $project->getKey())
            ->orderByDesc('version')
            ->get();
    }

    /**
     * @param  array{
     *     development_approach: string,
     *     approach_rationale: string,
     *     scope_items: list<array{
     *         code: string,
     *         title: string,
     *         type: string,
     *         parent_code?: string|null,
     *         description?: string|null,
     *         acceptance_criteria?: string|null,
     *         estimated_hours?: float|int|string|null,
     *         planned_cost?: float|int|string|null
     *     }>
     * }  $data
     */
    public function saveScopeApproach(Project $project, array $data, User $actor, Request $request): ProjectPlan
    {
        $this->guardEditableInPlanning($project);

        $plan = $this->findOrInitialize($project);
        $this->guardNotFrozen($plan);

        $oldValues = $plan->exists ? $this->snapshot($plan) : null;
        $isNew = ! $plan->exists;

        $normalizedScope = $this->normalizeScopeItems($data['scope_items']);
        if ($normalizedScope === []) {
            throw new DomainException('Debes registrar al menos un ítem de alcance (EDT/WBS o historia del backlog).');
        }

        $plan->project_id = (string) $project->getKey();
        $plan->development_approach = DevelopmentApproach::from($data['development_approach']);
        $plan->approach_rationale = trim($data['approach_rationale']);
        $plan->scope_items = $normalizedScope;
        $plan->baseline_status = $plan->baseline_status ?? BaselineStatus::Borrador;
        $plan->current_baseline_version = $plan->current_baseline_version ?? 0;
        $plan->save();

        $this->audit->record(
            action: $isNew ? 'planning.scope_created' : 'planning.scope_updated',
            entityType: 'project_plan',
            entityId: (string) $plan->getKey(),
            actor: $actor,
            oldValues: $oldValues,
            newValues: $this->snapshot($plan),
            request: $request,
        );

        $this->syncDeliverableIfPossible(
            $project,
            'PLA-ENFOQUE',
            true,
            'Enfoque de desarrollo y descomposición de alcance registrados.',
            $actor,
            $request,
        );

        return $plan;
    }

    /**
     * @param  array{
     *     schedule_activities: list<array{
     *         code: string,
     *         name: string,
     *         start_date: string,
     *         end_date: string,
     *         dependency_code?: string|null,
     *         is_milestone?: bool|int|string|null,
     *         scope_item_code?: string|null
     *     }>,
     *     budget_items: list<array{
     *         code: string,
     *         category: string,
     *         description: string,
     *         planned_amount: float|int|string
     *     }>
     * }  $data
     */
    public function saveScheduleAndBudget(Project $project, array $data, User $actor, Request $request): ProjectPlan
    {
        $this->guardEditableInPlanning($project);

        $plan = $this->findOrInitialize($project);
        $this->guardNotFrozen($plan);

        $oldValues = $plan->exists ? $this->snapshot($plan) : null;

        $activities = $this->normalizeScheduleActivities($data['schedule_activities']);
        $budgetItems = $this->normalizeBudgetItems($data['budget_items']);

        $plan->project_id = (string) $project->getKey();
        $plan->schedule_activities = $activities;
        $plan->budget_items = $budgetItems;
        $plan->baseline_status = $plan->baseline_status ?? BaselineStatus::Borrador;
        $plan->current_baseline_version = $plan->current_baseline_version ?? 0;
        $plan->save();

        $this->audit->record(
            action: 'planning.schedule_budget_updated',
            entityType: 'project_plan',
            entityId: (string) $plan->getKey(),
            actor: $actor,
            oldValues: $oldValues,
            newValues: $this->snapshot($plan),
            request: $request,
        );

        return $plan;
    }

    /**
     * @param  array{
     *     raci_entries: list<array{
     *         deliverable_or_activity: string,
     *         role_name: string,
     *         responsible_name: string,
     *         raci: string
     *     }>,
     *     communication_plans: list<array{
     *         audience: string,
     *         channel: string,
     *         frequency: string,
     *         owner: string,
     *         content_purpose: string
     *     }>,
     *     quality_criteria: list<array{
     *         deliverable_name: string,
     *         metric: string,
     *         acceptance_criteria: string,
     *         verification_method: string
     *     }>
     * }  $data
     */
    public function saveGovernance(Project $project, array $data, User $actor, Request $request): ProjectPlan
    {
        $this->guardEditableInPlanning($project);

        $plan = $this->findOrInitialize($project);
        $oldValues = $plan->exists ? $this->snapshot($plan) : null;

        $plan->project_id = (string) $project->getKey();
        $plan->raci_entries = $this->normalizeRaciEntries($data['raci_entries']);
        $plan->communication_plans = $this->normalizeCommunicationPlans($data['communication_plans']);
        $plan->quality_criteria = $this->normalizeQualityCriteria($data['quality_criteria']);
        $plan->baseline_status = $plan->baseline_status ?? BaselineStatus::Borrador;
        $plan->current_baseline_version = $plan->current_baseline_version ?? 0;
        $plan->save();

        $this->audit->record(
            action: 'planning.governance_updated',
            entityType: 'project_plan',
            entityId: (string) $plan->getKey(),
            actor: $actor,
            oldValues: $oldValues,
            newValues: $this->snapshot($plan),
            request: $request,
        );

        $this->syncRaciRisksDeliverable($project, $actor, $request);

        return $plan;
    }

    public function syncRaciRisksDeliverable(Project $project, User $actor, Request $request): void
    {
        $plan = $this->forProject($project);
        $hasRaci = $plan !== null && is_array($plan->raci_entries) && $plan->raci_entries !== [];
        $hasComms = $plan !== null && is_array($plan->communication_plans) && $plan->communication_plans !== [];
        $hasQuality = $plan !== null && is_array($plan->quality_criteria) && $plan->quality_criteria !== [];
        $hasRisks = ProjectRisk::query()->where('project_id', (string) $project->getKey())->exists();

        $complete = $hasRaci && $hasComms && $hasQuality && $hasRisks;
        $note = $complete
            ? 'Matriz RACI, comunicaciones, calidad y riesgos registrados.'
            : 'Pendiente completar RACI, comunicaciones, calidad o registro de riesgos.';

        $this->syncDeliverableIfPossible($project, 'PLA-RACI-RIESGOS', $complete, $note, $actor, $request);
    }

    public function approveBaseline(Project $project, ?string $comment, User $actor, Request $request): ProjectPlan
    {
        $this->guardEditableInPlanning($project);

        $plan = $this->forProject($project);
        if ($plan === null) {
            throw new DomainException('Debes registrar el plan del proyecto antes de aprobar las líneas base.');
        }

        if ($plan->isFrozen()) {
            throw new DomainException('Las líneas base ya están aprobadas y congeladas; usa solicitudes de cambio para modificarlas.');
        }

        $this->guardReadyForBaselineApproval($project, $plan);

        $oldValues = $this->snapshot($plan);
        $approvedAt = now()->toIso8601String();
        $nextVersion = max(1, (int) $plan->current_baseline_version + 1);

        $plan->baseline_status = BaselineStatus::Aprobada;
        $plan->current_baseline_version = $nextVersion;
        $plan->baseline_approved_at = $approvedAt;
        $plan->baseline_approved_by_id = (string) $actor->getKey();
        $plan->baseline_approval_comment = $comment !== null && trim($comment) !== '' ? trim($comment) : null;
        $plan->save();

        $timeline = $this->buildGanttTimeline($plan);

        BaselineVersion::create([
            'project_id' => (string) $project->getKey(),
            'version' => $nextVersion,
            'reason' => 'Aprobación inicial de la fase de Planificación',
            'approved_by_id' => (string) $actor->getKey(),
            'approved_at' => $approvedAt,
            'change_request_id' => null,
            'scope_snapshot' => [
                'development_approach' => $plan->development_approach?->value,
                'items' => $plan->scope_items ?? [],
            ],
            'schedule_snapshot' => [
                'start_date' => $timeline['min_date'],
                'end_date' => $timeline['max_date'],
                'total_days' => $timeline['total_days'],
                'activities' => $plan->schedule_activities ?? [],
            ],
            'cost_snapshot' => [
                'items' => $plan->budget_items ?? [],
                'total_bac' => $plan->totalBudgetAtCompletion(),
            ],
        ]);

        $this->audit->record(
            action: 'planning.baseline_approved',
            entityType: 'project_plan',
            entityId: (string) $plan->getKey(),
            actor: $actor,
            oldValues: $oldValues,
            newValues: $this->snapshot($plan),
            request: $request,
        );

        $this->syncDeliverableIfPossible(
            $project,
            'PLA-CRONOGRAMA-COSTOS',
            true,
            sprintf('Líneas base v%d aprobadas y congeladas (BAC: $%s).', $nextVersion, number_format($plan->totalBudgetAtCompletion(), 2)),
            $actor,
            $request,
        );

        return $plan;
    }

    /**
     * Calcula escala porcentual accesible para representar el diagrama de Gantt en Blade.
     *
     * @return array{
     *     min_date: string|null,
     *     max_date: string|null,
     *     total_days: int,
     *     bars: list<array{
     *         code: string,
     *         name: string,
     *         start_date: string,
     *         end_date: string,
     *         dependency_code: string|null,
     *         is_milestone: bool,
     *         scope_item_code: string|null,
     *         duration_days: int,
     *         offset_percent: float,
     *         width_percent: float
     *     }>
     * }
     */
    public function buildGanttTimeline(?ProjectPlan $plan): array
    {
        $activities = $plan !== null ? ($plan->schedule_activities ?? []) : [];
        if ($activities === []) {
            return [
                'min_date' => null,
                'max_date' => null,
                'total_days' => 0,
                'bars' => [],
            ];
        }

        $starts = array_map(static fn (array $item): Carbon => Carbon::parse((string) $item['start_date'])->startOfDay(), $activities);
        $ends = array_map(static fn (array $item): Carbon => Carbon::parse((string) $item['end_date'])->startOfDay(), $activities);

        $minDate = min($starts);
        $maxDate = max($ends);
        $totalSpanDays = max(1, (int) $minDate->diffInDays($maxDate) + 1);

        $bars = [];
        foreach ($activities as $activity) {
            $start = Carbon::parse((string) $activity['start_date'])->startOfDay();
            $end = Carbon::parse((string) $activity['end_date'])->startOfDay();
            $duration = max(1, (int) $start->diffInDays($end) + 1);
            $offsetDays = max(0, (int) $minDate->diffInDays($start));

            $offsetPercent = round(($offsetDays / $totalSpanDays) * 100, 2);
            $widthPercent = (bool) ($activity['is_milestone'] ?? false)
                ? max(2.5, round((1 / $totalSpanDays) * 100, 2))
                : max(3.0, round(($duration / $totalSpanDays) * 100, 2));

            $bars[] = [
                'code' => (string) $activity['code'],
                'name' => (string) $activity['name'],
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'dependency_code' => $activity['dependency_code'] ?? null,
                'is_milestone' => (bool) ($activity['is_milestone'] ?? false),
                'scope_item_code' => $activity['scope_item_code'] ?? null,
                'duration_days' => $duration,
                'offset_percent' => min(97.0, $offsetPercent),
                'width_percent' => min(100.0 - min(97.0, $offsetPercent), $widthPercent),
            ];
        }

        return [
            'min_date' => $minDate->toDateString(),
            'max_date' => $maxDate->toDateString(),
            'total_days' => $totalSpanDays,
            'bars' => $bars,
        ];
    }

    private function findOrInitialize(Project $project): ProjectPlan
    {
        return $this->forProject($project) ?? new ProjectPlan([
            'project_id' => (string) $project->getKey(),
            'baseline_status' => BaselineStatus::Borrador,
            'current_baseline_version' => 0,
        ]);
    }

    private function guardEditableInPlanning(Project $project): void
    {
        if ($project->status === ProjectStatus::Cerrado) {
            throw new DomainException('El proyecto está cerrado y no admite cambios en su planificación.');
        }

        if ($project->current_phase !== ProjectPhase::Planificacion) {
            throw new DomainException('Solo se puede editar la planificación mientras el proyecto está en la fase de Planificación.');
        }

        if ($this->phaseEngine->pendingTransition($project) !== null) {
            throw new DomainException('Existe una solicitud de transición pendiente; no puedes modificar la planificación ahora.');
        }
    }

    private function guardNotFrozen(ProjectPlan $plan): void
    {
        if ($plan->isFrozen()) {
            throw new DomainException('Las líneas base de alcance, cronograma y costo están congeladas; cualquier ajuste requiere una solicitud de cambio aprobada.');
        }
    }

    private function guardReadyForBaselineApproval(Project $project, ProjectPlan $plan): void
    {
        if ($plan->development_approach === null || empty($plan->scope_items)) {
            throw new DomainException('Debes completar el enfoque de desarrollo y la descomposición de alcance antes de aprobar líneas base.');
        }

        if (empty($plan->schedule_activities)) {
            throw new DomainException('Debes registrar al menos una actividad o hito en el cronograma antes de aprobar líneas base.');
        }

        if (empty($plan->budget_items)) {
            throw new DomainException('Debes registrar al menos una partida presupuestaria antes de aprobar líneas base.');
        }

        if (empty($plan->raci_entries) || empty($plan->communication_plans) || empty($plan->quality_criteria)) {
            throw new DomainException('Debes completar matriz RACI, plan de comunicaciones y criterios de calidad antes de aprobar líneas base.');
        }

        if (! ProjectRisk::query()->where('project_id', (string) $project->getKey())->exists()) {
            throw new DomainException('Debes registrar al menos un riesgo del proyecto antes de aprobar líneas base.');
        }
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    private function normalizeScopeItems(array $items): array
    {
        $seen = [];
        $normalized = [];

        foreach ($items as $item) {
            $code = mb_strtoupper(trim((string) ($item['code'] ?? '')));
            $title = trim((string) ($item['title'] ?? ''));
            if ($code === '' || $title === '') {
                continue;
            }
            if (in_array($code, $seen, true)) {
                throw new DomainException("El código de alcance {$code} está duplicado.");
            }
            $seen[] = $code;

            $type = mb_strtolower(trim((string) ($item['type'] ?? 'wbs')));
            if (! in_array($type, ['wbs', 'epic', 'story'], true)) {
                $type = 'wbs';
            }

            $parent = trim((string) ($item['parent_code'] ?? ''));

            $normalized[] = [
                'code' => $code,
                'title' => $title,
                'type' => $type,
                'parent_code' => $parent !== '' ? mb_strtoupper($parent) : null,
                'description' => ($desc = trim((string) ($item['description'] ?? ''))) !== '' ? $desc : null,
                'acceptance_criteria' => ($ac = trim((string) ($item['acceptance_criteria'] ?? ''))) !== '' ? $ac : null,
                'estimated_hours' => max(0.0, round((float) ($item['estimated_hours'] ?? 0), 2)),
                'planned_cost' => max(0.0, round((float) ($item['planned_cost'] ?? 0), 2)),
            ];
        }

        return $normalized;
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    private function normalizeScheduleActivities(array $items): array
    {
        $codes = [];
        $normalized = [];

        foreach ($items as $item) {
            $code = mb_strtoupper(trim((string) ($item['code'] ?? '')));
            $name = trim((string) ($item['name'] ?? ''));
            $start = trim((string) ($item['start_date'] ?? ''));
            $end = trim((string) ($item['end_date'] ?? ''));

            if ($code === '' || $name === '' || $start === '' || $end === '') {
                continue;
            }
            if (in_array($code, $codes, true)) {
                throw new DomainException("El código de actividad {$code} está duplicado.");
            }
            if (Carbon::parse($end)->lt(Carbon::parse($start))) {
                throw new DomainException("La actividad {$code} tiene fecha de fin anterior a la fecha de inicio.");
            }
            $codes[] = $code;

            $dep = trim((string) ($item['dependency_code'] ?? ''));
            $scopeCode = trim((string) ($item['scope_item_code'] ?? ''));

            $normalized[] = [
                'code' => $code,
                'name' => $name,
                'start_date' => Carbon::parse($start)->toDateString(),
                'end_date' => Carbon::parse($end)->toDateString(),
                'dependency_code' => $dep !== '' ? mb_strtoupper($dep) : null,
                'is_milestone' => filter_var($item['is_milestone'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'scope_item_code' => $scopeCode !== '' ? mb_strtoupper($scopeCode) : null,
            ];
        }

        if ($normalized === []) {
            throw new DomainException('Debes registrar al menos una actividad válida en el cronograma.');
        }

        foreach ($normalized as $activity) {
            $dep = $activity['dependency_code'];
            if ($dep !== null && ($dep === $activity['code'] || ! in_array($dep, $codes, true))) {
                throw new DomainException("La dependencia {$dep} de la actividad {$activity['code']} no es válida.");
            }
        }

        return $normalized;
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    private function normalizeBudgetItems(array $items): array
    {
        $codes = [];
        $normalized = [];

        foreach ($items as $item) {
            $code = mb_strtoupper(trim((string) ($item['code'] ?? '')));
            $category = trim((string) ($item['category'] ?? ''));
            $description = trim((string) ($item['description'] ?? ''));
            if ($code === '' || $category === '' || $description === '') {
                continue;
            }
            if (in_array($code, $codes, true)) {
                throw new DomainException("La partida presupuestaria {$code} está duplicada.");
            }
            $codes[] = $code;

            $normalized[] = [
                'code' => $code,
                'category' => $category,
                'description' => $description,
                'planned_amount' => max(0.0, round((float) ($item['planned_amount'] ?? 0), 2)),
            ];
        }

        if ($normalized === []) {
            throw new DomainException('Debes registrar al menos una partida en el presupuesto.');
        }

        return $normalized;
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, string>>
     */
    private function normalizeRaciEntries(array $items): array
    {
        $normalized = [];
        foreach ($items as $item) {
            $deliverable = trim((string) ($item['deliverable_or_activity'] ?? ''));
            $roleName = trim((string) ($item['role_name'] ?? ''));
            $responsibleName = trim((string) ($item['responsible_name'] ?? ''));
            $raci = mb_strtoupper(trim((string) ($item['raci'] ?? 'R')));
            if ($deliverable === '' || $roleName === '' || $responsibleName === '') {
                continue;
            }
            if (! in_array($raci, ['R', 'A', 'C', 'I'], true)) {
                throw new DomainException("El rol RACI {$raci} no es válido.");
            }
            $normalized[] = [
                'deliverable_or_activity' => $deliverable,
                'role_name' => $roleName,
                'responsible_name' => $responsibleName,
                'raci' => $raci,
            ];
        }

        return $normalized;
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, string>>
     */
    private function normalizeCommunicationPlans(array $items): array
    {
        $normalized = [];
        foreach ($items as $item) {
            $audience = trim((string) ($item['audience'] ?? ''));
            $channel = trim((string) ($item['channel'] ?? ''));
            $frequency = trim((string) ($item['frequency'] ?? ''));
            $owner = trim((string) ($item['owner'] ?? ''));
            $purpose = trim((string) ($item['content_purpose'] ?? ''));
            if ($audience === '' || $channel === '' || $frequency === '') {
                continue;
            }
            $normalized[] = [
                'audience' => $audience,
                'channel' => $channel,
                'frequency' => $frequency,
                'owner' => $owner,
                'content_purpose' => $purpose,
            ];
        }

        return $normalized;
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, string>>
     */
    private function normalizeQualityCriteria(array $items): array
    {
        $normalized = [];
        foreach ($items as $item) {
            $deliverable = trim((string) ($item['deliverable_name'] ?? ''));
            $metric = trim((string) ($item['metric'] ?? ''));
            $acceptance = trim((string) ($item['acceptance_criteria'] ?? ''));
            $method = trim((string) ($item['verification_method'] ?? ''));
            if ($deliverable === '' || $metric === '' || $acceptance === '') {
                continue;
            }
            $normalized[] = [
                'deliverable_name' => $deliverable,
                'metric' => $metric,
                'acceptance_criteria' => $acceptance,
                'verification_method' => $method,
            ];
        }

        return $normalized;
    }

    private function syncDeliverableIfPossible(
        Project $project,
        string $code,
        bool $completed,
        string $note,
        User $actor,
        Request $request,
    ): void {
        if ($this->phaseEngine->pendingTransition($project) !== null) {
            return;
        }

        $deliverables = $this->phaseEngine->deliverablesForPhase($project, ProjectPhase::Planificacion);
        foreach ($deliverables as $item) {
            if (($item['code'] ?? null) === $code) {
                $this->phaseEngine->syncDeliverable(
                    $project,
                    ProjectPhase::Planificacion,
                    $code,
                    $completed,
                    $note,
                    $actor,
                    $request,
                );

                return;
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(ProjectPlan $plan): array
    {
        return [
            'development_approach' => $plan->development_approach?->value,
            'scope_count' => count($plan->scope_items ?? []),
            'activities_count' => count($plan->schedule_activities ?? []),
            'budget_total_bac' => $plan->totalBudgetAtCompletion(),
            'raci_count' => count($plan->raci_entries ?? []),
            'communication_count' => count($plan->communication_plans ?? []),
            'quality_count' => count($plan->quality_criteria ?? []),
            'baseline_status' => $plan->baseline_status->value,
            'current_baseline_version' => $plan->current_baseline_version,
        ];
    }
}
