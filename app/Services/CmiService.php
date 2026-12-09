<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CharterStatus;
use App\Enums\HealthSignal;
use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\ProjectCharter;
use App\Models\Stakeholder;
use Carbon\CarbonImmutable;

class CmiService
{
    private const DAYS_YELLOW_THRESHOLD = 15;

    private const DAYS_RED_THRESHOLD = 30;

    public function __construct(
        private readonly PhaseEngineService $phaseEngine,
    ) {}

    /**
     * Calcula el Cuadro de Mando Integral básico de un proyecto individual.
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
     *     perspectives: array<string, array{title: string, indicator: string, value: string, detail: string}>
     * }
     */
    public function projectSummary(Project $project, ?CarbonImmutable $referenceNow = null): array
    {
        $now = $referenceNow ?? CarbonImmutable::now('UTC');
        $project = $this->phaseEngine->ensureInitialized($project);
        $project->loadMissing('manager');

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

        [$signal, $reasons] = $this->evaluateHealthSignal($project, $daysInPhase, $requiredPending);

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
            'perspectives' => $this->buildPerspectives($project, $daysInPhase, $completionPercent),
        ];
    }

    /**
     * Consolida el Cuadro de Mando del Portafolio para el Superadmin.
     *
     * @return array{
     *     totals: array{
     *         total_projects: int,
     *         active: int,
     *         paused: int,
     *         closed: int,
     *         total_budget_preliminary: float,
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
     *     projects: list<array<string, mixed>>
     * }
     */
    public function portfolioSummary(?CarbonImmutable $referenceNow = null): array
    {
        $now = $referenceNow ?? CarbonImmutable::now('UTC');
        $projects = Project::query()->with('manager')->orderBy('code')->get();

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

        $byManager = array_values($managerStats);
        usort($byManager, static fn (array $a, array $b): int => $b['total'] <=> $a['total']);

        return [
            'totals' => [
                'total_projects' => count($summaries),
                'active' => $active,
                'paused' => $paused,
                'closed' => $closed,
                'total_budget_preliminary' => round($totalBudget, 2),
                'alerts_count' => count($alerts),
            ],
            'by_phase' => $byPhase,
            'by_signal' => $bySignal,
            'by_manager' => $byManager,
            'alerts' => $alerts,
            'projects' => $summaries,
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
     * @return array{0: HealthSignal, 1: list<string>}
     */
    private function evaluateHealthSignal(Project $project, int $daysInPhase, int $requiredPending): array
    {
        if ($project->status === ProjectStatus::Cerrado) {
            return [HealthSignal::Verde, ['Proyecto cerrado formalmente.']];
        }

        $redReasons = [];
        $yellowReasons = [];

        if ($project->status === ProjectStatus::EnPausa) {
            $redReasons[] = 'El proyecto se encuentra en pausa.';
        }

        if ($requiredPending > 0 && $daysInPhase > self::DAYS_RED_THRESHOLD) {
            $redReasons[] = "Supera los 30 días en la fase {$project->current_phase->label()} con {$requiredPending} entregable(s) obligatorio(s) pendiente(s).";
        } elseif ($requiredPending > 0 && $daysInPhase >= self::DAYS_YELLOW_THRESHOLD) {
            $yellowReasons[] = "Lleva {$daysInPhase} días en {$project->current_phase->label()} con {$requiredPending} entregable(s) obligatorio(s) pendiente(s).";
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

        return [HealthSignal::Verde, ['Dentro de los umbrales normales de avance y plazo.']];
    }

    /**
     * @return array<string, array{title: string, indicator: string, value: string, detail: string}>
     */
    private function buildPerspectives(Project $project, int $daysInPhase, float $completionPercent): array
    {
        /** @var ProjectCharter|null $charter */
        $charter = ProjectCharter::query()->where('project_id', (string) $project->getKey())->first();
        $stakeholdersCount = Stakeholder::query()->where('project_id', (string) $project->getKey())->count();
        $auditCount = AuditLog::query()->where('entity_id', (string) $project->getKey())->count();

        $budget = $charter !== null ? $charter->preliminary_budget : $project->budget_preliminary;
        $charterApproved = $charter !== null && $charter->status === CharterStatus::Aprobada;

        return [
            'financiera' => [
                'title' => 'Financiera',
                'indicator' => 'Presupuesto preliminar asignado',
                'value' => $budget !== null ? '$'.number_format((float) $budget, 2) : 'No definido',
                'detail' => 'Referencia base para seguimiento EVM en iteraciones posteriores.',
            ],
            'cliente' => [
                'title' => 'Cliente / Interesados',
                'indicator' => 'Interesados y conformidad sponsor',
                'value' => "{$stakeholdersCount} interesado(s)",
                'detail' => $charterApproved ? 'Acta aprobada por el sponsor.' : 'Aprobación del sponsor pendiente o sin acta.',
            ],
            'procesos' => [
                'title' => 'Procesos internos',
                'indicator' => 'Cumplimiento de fase actual',
                'value' => "{$completionPercent}% ({$daysInPhase} días)",
                'detail' => "Fase vigente: {$project->current_phase->label()}.",
            ],
            'aprendizaje' => [
                'title' => 'Aprendizaje y crecimiento',
                'indicator' => 'Trazabilidad y gobernanza',
                'value' => "{$auditCount} evento(s)",
                'detail' => 'Registros de auditoría vinculados al proyecto.',
            ],
        ];
    }
}
