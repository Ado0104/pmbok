<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\HealthSignal;
use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Models\BaselineVersion;
use App\Models\EvmSnapshot;
use App\Models\Project;
use App\Models\User;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

class EvmService
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly PhaseEngineService $phaseEngine,
        private readonly ExecutionTaskService $taskService,
    ) {}

    /**
     * @return Collection<int, EvmSnapshot>
     */
    public function historyForProject(Project $project): Collection
    {
        return EvmSnapshot::query()
            ->where('project_id', (string) $project->getKey())
            ->orderByDesc('cutoff_date')
            ->orderByDesc('created_at')
            ->get();
    }

    public function latestForProject(Project $project): ?EvmSnapshot
    {
        /** @var EvmSnapshot|null $latest */
        $latest = EvmSnapshot::query()
            ->where('project_id', (string) $project->getKey())
            ->orderByDesc('cutoff_date')
            ->orderByDesc('created_at')
            ->first();

        return $latest;
    }

    /**
     * Calcula los indicadores EVM puros con precisión numérica antes de persistir.
     *
     * @return array{
     *     bac: float,
     *     pv: float,
     *     ev: float,
     *     ac: float,
     *     cv: float,
     *     sv: float,
     *     cpi: float,
     *     spi: float,
     *     eac: float,
     *     etc: float,
     *     vac: float,
     *     cost_signal: HealthSignal,
     *     schedule_signal: HealthSignal,
     *     overall_signal: HealthSignal
     * }
     */
    public function calculateMetrics(float $bac, float $plannedPercent, float $earnedPercent, float $actualCost): array
    {
        $cleanBac = max(0.0, round($bac, 2));
        $planned = max(0.0, min(100.0, $plannedPercent));
        $earned = max(0.0, min(100.0, $earnedPercent));
        $ac = max(0.0, round($actualCost, 2));

        $pv = round($cleanBac * ($planned / 100.0), 2);
        $ev = round($cleanBac * ($earned / 100.0), 2);
        $cv = round($ev - $ac, 2);
        $sv = round($ev - $pv, 2);

        $cpiRaw = $ac > 0.0 ? ($ev / $ac) : ($ev > 0.0 ? 1.0 : 1.0);
        $spiRaw = $pv > 0.0 ? ($ev / $pv) : 1.0;

        $cpi = round($cpiRaw, 4);
        $spi = round($spiRaw, 4);
        $eac = $cpiRaw > 0.0 ? round($cleanBac / $cpiRaw, 2) : $cleanBac;
        $etc = round(max(0.0, $eac - $ac), 2);
        $vac = round($cleanBac - $eac, 2);

        $costSignal = $this->signalForIndex($cpi);
        $scheduleSignal = $this->signalForIndex($spi);

        $overallSignal = match (true) {
            $costSignal === HealthSignal::Rojo || $scheduleSignal === HealthSignal::Rojo => HealthSignal::Rojo,
            $costSignal === HealthSignal::Amarillo || $scheduleSignal === HealthSignal::Amarillo => HealthSignal::Amarillo,
            default => HealthSignal::Verde,
        };

        return [
            'bac' => $cleanBac,
            'pv' => $pv,
            'ev' => $ev,
            'ac' => $ac,
            'cv' => $cv,
            'sv' => $sv,
            'cpi' => $cpi,
            'spi' => $spi,
            'eac' => $eac,
            'etc' => $etc,
            'vac' => $vac,
            'cost_signal' => $costSignal,
            'schedule_signal' => $scheduleSignal,
            'overall_signal' => $overallSignal,
        ];
    }

    /**
     * @param  array{
     *     cutoff_date: string,
     *     planned_percent: float|int|string,
     *     earned_percent?: float|int|string|null,
     *     ac?: float|int|string|null,
     *     notes?: string|null
     * }  $data
     */
    public function recordSnapshot(Project $project, array $data, User $actor, Request $request): EvmSnapshot
    {
        if ($project->status === ProjectStatus::Cerrado) {
            throw new DomainException('No se pueden registrar mediciones EVM en un proyecto cerrado.');
        }

        if (! in_array($project->current_phase, [ProjectPhase::Ejecucion, ProjectPhase::SeguimientoControl], true)) {
            throw new DomainException('Las mediciones EVM se registran en Ejecución o Seguimiento y control.');
        }

        $latestBaseline = BaselineVersion::query()
            ->where('project_id', (string) $project->getKey())
            ->orderByDesc('version')
            ->first();

        $baselineVersion = $latestBaseline !== null ? (int) $latestBaseline->version : 0;
        $bac = $latestBaseline !== null
            ? (float) ($latestBaseline->cost_snapshot['total_bac'] ?? 0.0)
            : (float) ($project->budget_preliminary ?? 0.0);

        if ($bac <= 0.0) {
            throw new DomainException('El proyecto no tiene un presupuesto BAC válido (> 0) en línea base o presupuesto preliminar.');
        }

        $execSummary = $this->taskService->summary($project);
        $planned = (float) $data['planned_percent'];
        $earned = isset($data['earned_percent']) && $data['earned_percent'] !== ''
            ? (float) $data['earned_percent']
            : $execSummary['average_progress_percent'];
        $ac = isset($data['ac']) && $data['ac'] !== ''
            ? (float) $data['ac']
            : $execSummary['actual_cost'];

        $metrics = $this->calculateMetrics($bac, $planned, $earned, $ac);

        $snapshot = EvmSnapshot::create([
            'project_id' => (string) $project->getKey(),
            'cutoff_date' => $data['cutoff_date'],
            'baseline_version' => $baselineVersion,
            'bac' => $metrics['bac'],
            'planned_percent' => $planned,
            'earned_percent' => $earned,
            'pv' => $metrics['pv'],
            'ev' => $metrics['ev'],
            'ac' => $metrics['ac'],
            'cv' => $metrics['cv'],
            'sv' => $metrics['sv'],
            'cpi' => $metrics['cpi'],
            'spi' => $metrics['spi'],
            'eac' => $metrics['eac'],
            'etc' => $metrics['etc'],
            'vac' => $metrics['vac'],
            'cost_signal' => $metrics['cost_signal'],
            'schedule_signal' => $metrics['schedule_signal'],
            'overall_signal' => $metrics['overall_signal'],
            'notes' => isset($data['notes']) ? trim((string) $data['notes']) : null,
            'recorded_by_id' => (string) $actor->getKey(),
        ]);

        $this->audit->record(
            action: 'evm.snapshot_recorded',
            entityType: 'evm_snapshot',
            entityId: (string) $snapshot->getKey(),
            actor: $actor,
            oldValues: null,
            newValues: [
                'project_id' => $snapshot->project_id,
                'cutoff_date' => $snapshot->cutoff_date,
                'cpi' => $snapshot->cpi,
                'spi' => $snapshot->spi,
                'eac' => $snapshot->eac,
                'overall_signal' => $snapshot->overall_signal->value,
            ],
            request: $request,
        );

        $this->syncEvmDeliverable($project, $snapshot, $actor, $request);

        return $snapshot;
    }

    private function signalForIndex(float $index): HealthSignal
    {
        return match (true) {
            $index >= 0.95 => HealthSignal::Verde,
            $index >= 0.85 => HealthSignal::Amarillo,
            default => HealthSignal::Rojo,
        };
    }

    private function syncEvmDeliverable(Project $project, EvmSnapshot $snapshot, User $actor, Request $request): void
    {
        if ($project->current_phase !== ProjectPhase::SeguimientoControl || $this->phaseEngine->pendingTransition($project) !== null) {
            return;
        }

        $note = sprintf('Corte %s · CPI %.2f · SPI %.2f · EAC $%s', $snapshot->cutoff_date, $snapshot->cpi, $snapshot->spi, number_format($snapshot->eac, 2));
        $deliverables = $this->phaseEngine->deliverablesForPhase($project, ProjectPhase::SeguimientoControl);
        foreach ($deliverables as $item) {
            if (($item['code'] ?? null) === 'SEG-EVM') {
                $this->phaseEngine->syncDeliverable($project, ProjectPhase::SeguimientoControl, 'SEG-EVM', true, $note, $actor, $request);

                return;
            }
        }
    }
}
