<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ChangeRequestStatus;
use App\Enums\CharterStatus;
use App\Enums\DeliverableAcceptanceStatus;
use App\Enums\HealthSignal;
use App\Enums\IncidentOrigin;
use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Models\AuditLog;
use App\Models\BaselineVersion;
use App\Models\ChangeRequest;
use App\Models\EvmSnapshot;
use App\Models\ExecutionDeliverable;
use App\Models\ExecutionTask;
use App\Models\KpiThreshold;
use App\Models\LessonLearned;
use App\Models\Project;
use App\Models\ProjectCharter;
use App\Models\ProjectClosure;
use App\Models\ProjectIncident;
use App\Models\ProjectPlan;
use App\Models\ProjectRisk;
use App\Models\Stakeholder;
use Carbon\CarbonImmutable;

class CmiService
{
    private readonly KpiThresholdService $thresholds;

    public function __construct(
        private readonly PhaseEngineService $phaseEngine,
        ?KpiThresholdService $thresholdService = null,
    ) {
        $this->thresholds = $thresholdService ?? new KpiThresholdService(new AuditService);
    }

    /**
     * Calcula el Cuadro de Mando Integral completo (4 perspectivas BSC y tendencias) de un proyecto.
     *
     * @return array{
     *     project: Project,
     *     phase_label: string,
     *     phase_order: int,
     *     entered_phase_at: string,
     *     days_in_phase: int,
     *     deliverables: array{
     *         required_total: int,
     *         required_completed: int,
     *         required_pending: int,
     *         total: int,
     *         completed: int,
     *         completion_percent: float,
     *         items: list<array<string, mixed>>,
     *         pending_items: list<array<string, mixed>>
     *     },
     *     signal: HealthSignal,
     *     signal_reasons: list<string>,
     *     health_score: int,
     *     financials: array{bac: float, ac: float, eac: float, cpi: float|null, spi: float|null, budget_variance: float},
     *     perspectives: array<string, array{title: string, indicator: string, value: string, detail: string}>,
     *     bsc: array<string, list<array{name: string, value: string, target: string, signal: HealthSignal}>>,
     *     trends: list<array{cutoff_date: string, cpi: float, spi: float, pv: float, ev: float, ac: float}>,
     *     thresholds: KpiThreshold
     * }
     */
    public function projectSummary(Project $project, ?CarbonImmutable $referenceNow = null): array
    {
        $now = $referenceNow ?? CarbonImmutable::now('UTC');
        $project = $this->phaseEngine->ensureInitialized($project);
        $project->loadMissing('manager');
        $thresholds = $this->thresholds->current();

        $deliverables = $this->phaseEngine->deliverablesForPhase($project);
        $pendingItems = $this->phaseEngine->pendingRequiredDeliverables($project);

        $total = count($deliverables);
        $completed = count(array_filter($deliverables, static fn (array $item): bool => (bool) ($item['completed'] ?? false)));
        $requiredItems = array_filter($deliverables, static fn (array $item): bool => (bool) ($item['required'] ?? false));
        $requiredTotal = count($requiredItems);
        $requiredPending = count($pendingItems);
        $requiredCompleted = max(0, $requiredTotal - $requiredPending);

        $completionPercent = $requiredTotal > 0
            ? round(($requiredCompleted / $requiredTotal) * 100, 1)
            : ($total > 0 ? round(($completed / $total) * 100, 1) : 100.0);

        $enteredAt = $this->resolvePhaseEntryDate($project, $now);
        $daysInPhase = max(0, (int) $enteredAt->diffInDays($now));

        $collected = $this->collectProjectMetrics($project);

        [$signal, $reasons] = $this->evaluateHealthSignal(
            $project,
            $daysInPhase,
            $requiredPending,
            $collected,
            $thresholds,
        );

        $healthScore = $this->calculateHealthScore($project, $signal, $completionPercent, $collected);
        $bsc = $this->buildBalancedScorecard($project, $daysInPhase, $completionPercent, $collected, $thresholds);

        return [
            'project' => $project,
            'phase_label' => $project->current_phase->label(),
            'phase_order' => $project->current_phase->order(),
            'entered_phase_at' => $enteredAt->toDateString(),
            'days_in_phase' => $daysInPhase,
            'deliverables' => [
                'required_total' => $requiredTotal,
                'required_completed' => $requiredCompleted,
                'required_pending' => $requiredPending,
                'total' => $total,
                'completed' => $completed,
                'completion_percent' => $completionPercent,
                'items' => $deliverables,
                'pending_items' => $pendingItems,
            ],
            'signal' => $signal,
            'signal_reasons' => $reasons,
            'health_score' => $healthScore,
            'financials' => [
                'bac' => $collected['bac'],
                'ac' => $collected['ac'],
                'eac' => $collected['eac'],
                'cpi' => $collected['cpi'],
                'spi' => $collected['spi'],
                'budget_variance' => round($collected['bac'] - $collected['eac'], 2),
            ],
            'perspectives' => $this->buildPerspectives($project, $daysInPhase, $completionPercent, $collected),
            'bsc' => $bsc,
            'trends' => $collected['trends'],
            'thresholds' => $thresholds,
        ];
    }

    /**
     * Consolida el Cuadro de Mando del Portafolio para el Superadmin con ranking y BAC vs. AC.
     *
     * @return array{
     *     totals: array{
     *         total_projects: int,
     *         active: int,
     *         paused: int,
     *         closed: int,
     *         total_budget_preliminary: float,
     *         total_bac: float,
     *         total_ac: float,
     *         budget_execution_percent: float,
     *         alerts_count: int
     *     },
     *     by_phase: array<string, int>,
     *     by_signal: array<string, int>,
     *     by_manager: list<array{
     *         manager_id: string,
     *         manager_name: string,
     *         total: int,
     *         verde: int,
     *         amarillo: int,
     *         rojo: int
     *     }>,
     *     alerts: list<array<string, mixed>>,
     *     ranking: list<array<string, mixed>>,
     *     projects: list<array<string, mixed>>,
     *     thresholds: KpiThreshold
     * }
     */
    public function portfolioSummary(?CarbonImmutable $referenceNow = null): array
    {
        $now = $referenceNow ?? CarbonImmutable::now('UTC');
        $projects = Project::query()->with('manager')->orderBy('code')->get();
        $thresholds = $this->thresholds->current();

        $byPhase = [];
        foreach (ProjectPhase::ordered() as $phase) {
            $byPhase[$phase->value] = 0;
        }

        $bySignal = [
            HealthSignal::Verde->value => 0,
            HealthSignal::Amarillo->value => 0,
            HealthSignal::Rojo->value => 0,
        ];

        $active = 0;
        $paused = 0;
        $closed = 0;
        $totalBudget = 0.0;
        $totalBac = 0.0;
        $totalAc = 0.0;
        $managerStats = [];
        $summaries = [];
        $alerts = [];

        foreach ($projects as $project) {
            $summary = $this->projectSummary($project, $now);
            $summaries[] = $summary;

            $phaseKey = $project->current_phase->value;
            $byPhase[$phaseKey] = ($byPhase[$phaseKey] ?? 0) + 1;

            $signalKey = $summary['signal']->value;
            $bySignal[$signalKey]++;

            match ($project->status) {
                ProjectStatus::Activo => $active++,
                ProjectStatus::EnPausa => $paused++,
                ProjectStatus::Cerrado => $closed++,
            };

            $totalBudget += (float) ($project->budget_preliminary ?? 0.0);
            $totalBac += (float) $summary['financials']['bac'];
            $totalAc += (float) $summary['financials']['ac'];

            $managerId = (string) $project->manager_id;
            $manager = $project->manager;
            $managerName = $manager !== null ? $manager->name : 'Sin gerente asignado';

            if (! isset($managerStats[$managerId])) {
                $managerStats[$managerId] = [
                    'manager_id' => $managerId,
                    'manager_name' => $managerName,
                    'total' => 0,
                    'verde' => 0,
                    'amarillo' => 0,
                    'rojo' => 0,
                ];
            }

            $managerStats[$managerId]['total']++;
            $managerStats[$managerId][$signalKey]++;

            if ($summary['signal'] !== HealthSignal::Verde) {
                $alerts[] = $summary;
            }
        }

        usort($alerts, static function (array $a, array $b): int {
            /** @var HealthSignal $sigA */
            $sigA = $a['signal'];
            /** @var HealthSignal $sigB */
            $sigB = $b['signal'];

            $sevCmp = $sigB->severity() <=> $sigA->severity();
            if ($sevCmp !== 0) {
                return $sevCmp;
            }

            return $b['days_in_phase'] <=> $a['days_in_phase'];
        });

        $ranking = $summaries;
        usort($ranking, static function (array $a, array $b): int {
            $scoreCmp = $b['health_score'] <=> $a['health_score'];
            if ($scoreCmp !== 0) {
                return $scoreCmp;
            }

            /** @var Project $pA */
            $pA = $a['project'];
            /** @var Project $pB */
            $pB = $b['project'];

            return strcmp($pA->code, $pB->code);
        });

        $byManager = array_values($managerStats);
        usort($byManager, static fn (array $a, array $b): int => $b['total'] <=> $a['total']);

        $execPercent = $totalBac > 0 ? round(($totalAc / $totalBac) * 100, 1) : 0.0;

        return [
            'totals' => [
                'total_projects' => count($summaries),
                'active' => $active,
                'paused' => $paused,
                'closed' => $closed,
                'total_budget_preliminary' => round($totalBudget, 2),
                'total_bac' => round($totalBac, 2),
                'total_ac' => round($totalAc, 2),
                'budget_execution_percent' => $execPercent,
                'alerts_count' => count($alerts),
            ],
            'by_phase' => $byPhase,
            'by_signal' => $bySignal,
            'by_manager' => $byManager,
            'alerts' => $alerts,
            'ranking' => $ranking,
            'projects' => $summaries,
            'thresholds' => $thresholds,
        ];
    }

    /**
     * @return array{
     *     bac: float,
     *     ac: float,
     *     eac: float,
     *     cpi: float|null,
     *     spi: float|null,
     *     milestones_total: int,
     *     deliverables_total: int,
     *     deliverables_accepted: int,
     *     deliverables_accepted_pct: float,
     *     client_open_incidents: int,
     *     high_open_risks: int,
     *     changes_approved: int,
     *     changes_rejected: int,
     *     changes_pending: int,
     *     lessons_count: int,
     *     actual_hours: float,
     *     satisfaction: int|null,
     *     charter_approved: bool,
     *     stakeholders_count: int,
     *     audit_count: int,
     *     trends: list<array{cutoff_date: string, cpi: float, spi: float, pv: float, ev: float, ac: float}>
     * }
     */
    private function collectProjectMetrics(Project $project): array
    {
        $projectId = (string) $project->getKey();

        /** @var ProjectCharter|null $charter */
        $charter = ProjectCharter::query()->where('project_id', $projectId)->first();
        $stakeholdersCount = Stakeholder::query()->where('project_id', $projectId)->count();
        $auditCount = AuditLog::query()->where('entity_id', $projectId)->count();

        /** @var BaselineVersion|null $baseline */
        $baseline = BaselineVersion::query()->where('project_id', $projectId)->orderByDesc('version')->first();
        /** @var ProjectPlan|null $plan */
        $plan = ProjectPlan::query()->where('project_id', $projectId)->first();

        $bac = $baseline !== null
            ? (float) ($baseline->cost_snapshot['total_bac'] ?? 0.0)
            : ($plan !== null && $plan->totalBudgetAtCompletion() > 0 ? $plan->totalBudgetAtCompletion() : (float) ($project->budget_preliminary ?? 0.0));

        $tasks = ExecutionTask::query()->where('project_id', $projectId)->get();
        $taskAc = 0.0;
        $actualHours = 0.0;
        foreach ($tasks as $task) {
            $taskAc += $task->actual_cost;
            $actualHours += $task->actual_hours;
        }

        $evmSnapshots = EvmSnapshot::query()->where('project_id', $projectId)->orderBy('cutoff_date')->get();
        /** @var EvmSnapshot|null $latestEvm */
        $latestEvm = $evmSnapshots->last();

        $ac = $latestEvm !== null ? $latestEvm->ac : round($taskAc, 2);
        $eac = $latestEvm !== null ? $latestEvm->eac : $bac;
        $cpi = $latestEvm?->cpi;
        $spi = $latestEvm?->spi;

        $trends = [];
        foreach ($evmSnapshots as $snap) {
            $trends[] = [
                'cutoff_date' => $snap->cutoff_date,
                'cpi' => $snap->cpi,
                'spi' => $snap->spi,
                'pv' => $snap->pv,
                'ev' => $snap->ev,
                'ac' => $snap->ac,
            ];
        }

        $milestonesTotal = 0;
        $activities = $plan !== null ? ($plan->schedule_activities ?? []) : [];
        foreach ($activities as $act) {
            if ((bool) ($act['is_milestone'] ?? false)) {
                $milestonesTotal++;
            }
        }

        $execDeliverables = ExecutionDeliverable::query()->where('project_id', $projectId)->get();
        $delivTotal = $execDeliverables->count();
        $delivAccepted = $execDeliverables->where('status', DeliverableAcceptanceStatus::Aceptado)->count();
        $delivPct = $delivTotal > 0 ? round(($delivAccepted / $delivTotal) * 100, 1) : 0.0;

        $clientIncidents = ProjectIncident::query()
            ->where('project_id', $projectId)
            ->where('origin', IncidentOrigin::Cliente->value)
            ->get()
            ->filter(static fn (ProjectIncident $inc): bool => $inc->status->isOpen())
            ->count();

        $highOpenRisks = ProjectRisk::query()
            ->where('project_id', $projectId)
            ->get()
            ->filter(static fn (ProjectRisk $risk): bool => $risk->isHighSeverity() && $risk->status->isOpen())
            ->count();

        $changes = ChangeRequest::query()->where('project_id', $projectId)->get();
        $changesApproved = $changes->where('status', ChangeRequestStatus::Aprobada)->count();
        $changesRejected = $changes->where('status', ChangeRequestStatus::Rechazada)->count();
        $changesPending = $changes->where('status', ChangeRequestStatus::Pendiente)->count();

        $lessonsCount = LessonLearned::query()->where('project_id', $projectId)->count();
        /** @var ProjectClosure|null $closure */
        $closure = ProjectClosure::query()->where('project_id', $projectId)->first();

        return [
            'bac' => round($bac, 2),
            'ac' => round($ac, 2),
            'eac' => round($eac, 2),
            'cpi' => $cpi,
            'spi' => $spi,
            'milestones_total' => $milestonesTotal,
            'deliverables_total' => $delivTotal,
            'deliverables_accepted' => $delivAccepted,
            'deliverables_accepted_pct' => $delivPct,
            'client_open_incidents' => $clientIncidents,
            'high_open_risks' => $highOpenRisks,
            'changes_approved' => $changesApproved,
            'changes_rejected' => $changesRejected,
            'changes_pending' => $changesPending,
            'lessons_count' => $lessonsCount,
            'actual_hours' => round($actualHours, 2),
            'satisfaction' => $closure?->client_satisfaction_score,
            'charter_approved' => $charter !== null && $charter->status === CharterStatus::Aprobada,
            'stakeholders_count' => $stakeholdersCount,
            'audit_count' => $auditCount,
            'trends' => $trends,
        ];
    }

    private function resolvePhaseEntryDate(Project $project, CarbonImmutable $fallback): CarbonImmutable
    {
        $targetPhase = $project->current_phase->value;
        $transitions = array_reverse($project->phase_transitions ?? []);

        foreach ($transitions as $transition) {
            $action = (string) ($transition['action'] ?? '');
            $toPhase = (string) ($transition['to_phase'] ?? '');

            if (in_array($action, ['approved', 'reopened'], true) && $toPhase === $targetPhase && ! empty($transition['decided_at'])) {
                return CarbonImmutable::parse((string) $transition['decided_at'], 'UTC');
            }
        }

        if ($project->created_at !== null) {
            return CarbonImmutable::instance($project->created_at->toDateTimeImmutable())->setTimezone('UTC');
        }

        return $fallback;
    }

    /**
     * @param  array<string, mixed>  $metrics
     * @return array{0: HealthSignal, 1: list<string>}
     */
    private function evaluateHealthSignal(
        Project $project,
        int $daysInPhase,
        int $requiredPending,
        array $metrics,
        KpiThreshold $thresholds,
    ): array {
        if ($project->status === ProjectStatus::Cerrado) {
            return [HealthSignal::Verde, ['Proyecto cerrado formalmente.']];
        }

        $redReasons = [];
        $yellowReasons = [];

        if ($project->status === ProjectStatus::EnPausa) {
            $redReasons[] = 'El proyecto se encuentra en pausa.';
        }

        if ($requiredPending > 0 && $daysInPhase > $thresholds->days_red_min) {
            $redReasons[] = "Supera los {$thresholds->days_red_min} días en la fase {$project->current_phase->label()} con {$requiredPending} entregable(s) obligatorio(s) pendiente(s).";
        } elseif ($requiredPending > 0 && $daysInPhase >= $thresholds->days_yellow_min) {
            $yellowReasons[] = "Lleva {$daysInPhase} días en {$project->current_phase->label()} con {$requiredPending} entregable(s) obligatorio(s) pendiente(s).";
        }

        $cpi = $metrics['cpi'];
        if ($cpi !== null) {
            if ($cpi < $thresholds->cpi_yellow_min) {
                $redReasons[] = sprintf('CPI crítico (%.2f < %.2f).', $cpi, $thresholds->cpi_yellow_min);
            } elseif ($cpi < $thresholds->cpi_green_min) {
                $yellowReasons[] = sprintf('CPI en alerta (%.2f < %.2f).', $cpi, $thresholds->cpi_green_min);
            }
        }

        $spi = $metrics['spi'];
        if ($spi !== null) {
            if ($spi < $thresholds->spi_yellow_min) {
                $redReasons[] = sprintf('SPI crítico (%.2f < %.2f).', $spi, $thresholds->spi_yellow_min);
            } elseif ($spi < $thresholds->spi_green_min) {
                $yellowReasons[] = sprintf('SPI en alerta (%.2f < %.2f).', $spi, $thresholds->spi_green_min);
            }
        }

        $highRisks = (int) $metrics['high_open_risks'];
        if ($highRisks >= $thresholds->high_risks_red_min) {
            $redReasons[] = "{$highRisks} riesgos altos/críticos abiertos.";
        } elseif ($highRisks >= $thresholds->high_risks_yellow_min) {
            $yellowReasons[] = "{$highRisks} riesgo(s) alto(s) abierto(s).";
        }

        $clientIncidents = (int) $metrics['client_open_incidents'];
        if ($clientIncidents >= $thresholds->client_incidents_red_min) {
            $redReasons[] = "{$clientIncidents} incidentes abiertos reportados por el cliente.";
        } elseif ($clientIncidents >= $thresholds->client_incidents_yellow_min) {
            $yellowReasons[] = "{$clientIncidents} incidente(s) abierto(s) del cliente.";
        }

        $transitions = $project->phase_transitions ?? [];
        $lastTransition = $transitions !== [] ? $transitions[count($transitions) - 1] : null;
        if (
            is_array($lastTransition)
            && ($lastTransition['action'] ?? '') === 'rejected'
            && $this->phaseEngine->pendingTransition($project) === null
        ) {
            $yellowReasons[] = 'La última solicitud de avance de fase fue rechazada y requiere atención.';
        }

        if ($redReasons !== []) {
            return [HealthSignal::Rojo, array_merge($redReasons, $yellowReasons)];
        }

        if ($yellowReasons !== []) {
            return [HealthSignal::Amarillo, $yellowReasons];
        }

        return [HealthSignal::Verde, ['Dentro de los umbrales normales de avance, EVM, riesgos y plazo.']];
    }

    /**
     * @param  array<string, mixed>  $metrics
     */
    private function calculateHealthScore(Project $project, HealthSignal $signal, float $completionPercent, array $metrics): int
    {
        if ($project->status === ProjectStatus::Cerrado) {
            return 100;
        }

        $base = match ($signal) {
            HealthSignal::Verde => 85,
            HealthSignal::Amarillo => 55,
            HealthSignal::Rojo => 25,
        };

        $bonus = (int) round(($completionPercent / 100) * 15);
        $penalty = min(20, ((int) $metrics['high_open_risks'] * 5) + ((int) $metrics['client_open_incidents'] * 4));

        return max(0, min(100, $base + $bonus - $penalty));
    }

    /**
     * @param  array<string, mixed>  $metrics
     * @return array<string, list<array{name: string, value: string, target: string, signal: HealthSignal}>>
     */
    private function buildBalancedScorecard(
        Project $project,
        int $daysInPhase,
        float $completionPercent,
        array $metrics,
        KpiThreshold $thresholds,
    ): array {
        $cpi = $metrics['cpi'];
        $spi = $metrics['spi'];
        $cpiSignal = $cpi === null ? HealthSignal::Verde : ($cpi >= $thresholds->cpi_green_min ? HealthSignal::Verde : ($cpi >= $thresholds->cpi_yellow_min ? HealthSignal::Amarillo : HealthSignal::Rojo));
        $spiSignal = $spi === null ? HealthSignal::Verde : ($spi >= $thresholds->spi_green_min ? HealthSignal::Verde : ($spi >= $thresholds->spi_yellow_min ? HealthSignal::Amarillo : HealthSignal::Rojo));
        $riskCount = (int) $metrics['high_open_risks'];
        $riskSignal = $riskCount >= $thresholds->high_risks_red_min ? HealthSignal::Rojo : ($riskCount >= $thresholds->high_risks_yellow_min ? HealthSignal::Amarillo : HealthSignal::Verde);
        $incCount = (int) $metrics['client_open_incidents'];
        $incSignal = $incCount >= $thresholds->client_incidents_red_min ? HealthSignal::Rojo : ($incCount >= $thresholds->client_incidents_yellow_min ? HealthSignal::Amarillo : HealthSignal::Verde);

        $sat = $metrics['satisfaction'];
        $satSignal = $sat === null
            ? ($metrics['charter_approved'] ? HealthSignal::Verde : HealthSignal::Amarillo)
            : ($sat >= $thresholds->satisfaction_green_min ? HealthSignal::Verde : ($sat >= $thresholds->satisfaction_yellow_min ? HealthSignal::Amarillo : HealthSignal::Rojo));

        $variance = round((float) $metrics['bac'] - (float) $metrics['eac'], 2);

        return [
            'financiera' => [
                [
                    'name' => 'CPI (Desempeño de costo)',
                    'value' => $cpi !== null ? number_format((float) $cpi, 2) : 'Sin corte EVM',
                    'target' => '≥ '.number_format($thresholds->cpi_green_min, 2),
                    'signal' => $cpiSignal,
                ],
                [
                    'name' => 'Desviación de presupuesto (BAC - EAC)',
                    'value' => '$'.number_format($variance, 2),
                    'target' => '≥ $0.00',
                    'signal' => $variance >= 0 ? HealthSignal::Verde : HealthSignal::Amarillo,
                ],
                [
                    'name' => 'EAC frente al BAC',
                    'value' => '$'.number_format((float) $metrics['eac'], 2).' / $'.number_format((float) $metrics['bac'], 2),
                    'target' => 'EAC ≤ BAC',
                    'signal' => $metrics['eac'] <= $metrics['bac'] ? HealthSignal::Verde : $cpiSignal,
                ],
            ],
            'cliente' => [
                [
                    'name' => 'Entregables aceptados por cliente',
                    'value' => $metrics['deliverables_total'] > 0 ? "{$metrics['deliverables_accepted_pct']}% ({$metrics['deliverables_accepted']}/{$metrics['deliverables_total']})" : '0 entregables',
                    'target' => '100%',
                    'signal' => $metrics['deliverables_total'] === 0 || $metrics['deliverables_accepted_pct'] >= 80 ? HealthSignal::Verde : HealthSignal::Amarillo,
                ],
                [
                    'name' => 'Satisfacción del sponsor / cliente',
                    'value' => $sat !== null ? "{$sat}/5" : ($metrics['charter_approved'] ? 'Acta aprobada' : 'Pendiente'),
                    'target' => '≥ '.number_format($thresholds->satisfaction_green_min, 1).'/5',
                    'signal' => $satSignal,
                ],
                [
                    'name' => 'Incidentes abiertos del cliente',
                    'value' => (string) $incCount,
                    'target' => '< '.$thresholds->client_incidents_yellow_min,
                    'signal' => $incSignal,
                ],
            ],
            'procesos' => [
                [
                    'name' => 'SPI (Desempeño de cronograma)',
                    'value' => $spi !== null ? number_format((float) $spi, 2) : 'Sin corte EVM',
                    'target' => '≥ '.number_format($thresholds->spi_green_min, 2),
                    'signal' => $spiSignal,
                ],
                [
                    'name' => 'Cumplimiento de fase e hitos',
                    'value' => "{$completionPercent}% ({$metrics['milestones_total']} hitos · {$daysInPhase}d)",
                    'target' => '100% fase actual',
                    'signal' => $daysInPhase > $thresholds->days_red_min ? HealthSignal::Rojo : ($completionPercent >= 100 ? HealthSignal::Verde : HealthSignal::Amarillo),
                ],
                [
                    'name' => 'Cambios aprobados / rechazados / pendientes',
                    'value' => "{$metrics['changes_approved']} aprob. / {$metrics['changes_rejected']} rech. / {$metrics['changes_pending']} pend.",
                    'target' => '0 pendientes',
                    'signal' => $metrics['changes_pending'] > 0 ? HealthSignal::Amarillo : HealthSignal::Verde,
                ],
                [
                    'name' => 'Riesgos altos abiertos',
                    'value' => (string) $riskCount,
                    'target' => '< '.$thresholds->high_risks_yellow_min,
                    'signal' => $riskSignal,
                ],
            ],
            'aprendizaje' => [
                [
                    'name' => 'Lecciones aprendidas registradas',
                    'value' => (string) $metrics['lessons_count'],
                    'target' => '≥ 1 por fase de control/cierre',
                    'signal' => $metrics['lessons_count'] > 0 || $project->current_phase->order() < 4 ? HealthSignal::Verde : HealthSignal::Amarillo,
                ],
                [
                    'name' => 'Horas ejecutadas y trazabilidad',
                    'value' => number_format((float) $metrics['actual_hours'], 1)." h · {$metrics['audit_count']} logs",
                    'target' => 'Registro continuo',
                    'signal' => HealthSignal::Verde,
                ],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $metrics
     * @return array<string, array{title: string, indicator: string, value: string, detail: string}>
     */
    private function buildPerspectives(Project $project, int $daysInPhase, float $completionPercent, array $metrics): array
    {
        $cpiText = $metrics['cpi'] !== null ? 'CPI '.number_format((float) $metrics['cpi'], 2) : 'Sin corte EVM';
        $spiText = $metrics['spi'] !== null ? 'SPI '.number_format((float) $metrics['spi'], 2) : "{$completionPercent}% fase";

        return [
            'financiera' => [
                'title' => 'Financiera',
                'indicator' => 'BAC vs. Ejecutado (AC) y CPI',
                'value' => '$'.number_format((float) $metrics['ac'], 2).' / $'.number_format((float) $metrics['bac'], 2),
                'detail' => "{$cpiText} · EAC proyectado: $".number_format((float) $metrics['eac'], 2),
            ],
            'cliente' => [
                'title' => 'Cliente / Interesados',
                'indicator' => 'Aceptación, satisfacción e incidentes',
                'value' => "{$metrics['stakeholders_count']} interesado(s) · {$metrics['client_open_incidents']} inc.",
                'detail' => $metrics['deliverables_total'] > 0
                    ? "Entregables aceptados: {$metrics['deliverables_accepted']}/{$metrics['deliverables_total']} ({$metrics['deliverables_accepted_pct']}%)."
                    : ($metrics['charter_approved'] ? 'Acta aprobada por el sponsor.' : 'Aprobación del sponsor pendiente o sin acta.'),
            ],
            'procesos' => [
                'title' => 'Procesos internos',
                'indicator' => 'SPI, cambios y riesgos altos',
                'value' => "{$spiText} ({$daysInPhase} días)",
                'detail' => "Fase {$project->current_phase->label()} · Riesgos altos abiertos: {$metrics['high_open_risks']} · Cambios pend.: {$metrics['changes_pending']}.",
            ],
            'aprendizaje' => [
                'title' => 'Aprendizaje y crecimiento',
                'indicator' => 'Lecciones aprendidas y horas reales',
                'value' => "{$metrics['lessons_count']} lección(es) · ".number_format((float) $metrics['actual_hours'], 1).' h',
                'detail' => "{$metrics['audit_count']} evento(s) de auditoría registrados.",
            ],
        ];
    }
}
