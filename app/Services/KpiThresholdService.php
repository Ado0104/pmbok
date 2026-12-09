<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\KpiThreshold;
use App\Models\User;
use DomainException;
use Illuminate\Http\Request;

class KpiThresholdService
{
    public function __construct(
        private readonly AuditService $audit,
    ) {}

    public function current(): KpiThreshold
    {
        /** @var KpiThreshold|null $existing */
        $existing = KpiThreshold::query()->where('key', 'default')->first();
        if ($existing !== null) {
            return $existing;
        }

        return new KpiThreshold([
            'key' => 'default',
            'cpi_green_min' => 0.95,
            'cpi_yellow_min' => 0.85,
            'spi_green_min' => 0.95,
            'spi_yellow_min' => 0.85,
            'days_yellow_min' => 15,
            'days_red_min' => 30,
            'high_risks_yellow_min' => 1,
            'high_risks_red_min' => 3,
            'client_incidents_yellow_min' => 1,
            'client_incidents_red_min' => 3,
            'satisfaction_green_min' => 4.0,
            'satisfaction_yellow_min' => 3.0,
        ]);
    }

    /**
     * @param  array{
     *     cpi_green_min: float|int|string,
     *     cpi_yellow_min: float|int|string,
     *     spi_green_min: float|int|string,
     *     spi_yellow_min: float|int|string,
     *     days_yellow_min: int|string,
     *     days_red_min: int|string,
     *     high_risks_yellow_min: int|string,
     *     high_risks_red_min: int|string,
     *     client_incidents_yellow_min: int|string,
     *     client_incidents_red_min: int|string,
     *     satisfaction_green_min: float|int|string,
     *     satisfaction_yellow_min: float|int|string
     * }  $data
     */
    public function update(array $data, User $actor, Request $request): KpiThreshold
    {
        $cpiGreen = round((float) $data['cpi_green_min'], 2);
        $cpiYellow = round((float) $data['cpi_yellow_min'], 2);
        $spiGreen = round((float) $data['spi_green_min'], 2);
        $spiYellow = round((float) $data['spi_yellow_min'], 2);
        $daysYellow = (int) $data['days_yellow_min'];
        $daysRed = (int) $data['days_red_min'];
        $riskYellow = (int) $data['high_risks_yellow_min'];
        $riskRed = (int) $data['high_risks_red_min'];
        $incYellow = (int) $data['client_incidents_yellow_min'];
        $incRed = (int) $data['client_incidents_red_min'];
        $satGreen = round((float) $data['satisfaction_green_min'], 2);
        $satYellow = round((float) $data['satisfaction_yellow_min'], 2);

        if ($cpiGreen < $cpiYellow || $spiGreen < $spiYellow || $satGreen < $satYellow) {
            throw new DomainException('El umbral verde de índices/satisfacción debe ser mayor o igual al umbral amarillo.');
        }

        if ($daysRed <= $daysYellow || $riskRed <= $riskYellow || $incRed <= $incYellow) {
            throw new DomainException('El umbral rojo de días, riesgos e incidentes debe ser mayor al umbral amarillo.');
        }

        $previous = $this->current();
        $oldValues = $previous->exists ? $this->snapshot($previous) : null;

        /** @var KpiThreshold $threshold */
        $threshold = KpiThreshold::query()->updateOrCreate(
            ['key' => 'default'],
            [
                'cpi_green_min' => $cpiGreen,
                'cpi_yellow_min' => $cpiYellow,
                'spi_green_min' => $spiGreen,
                'spi_yellow_min' => $spiYellow,
                'days_yellow_min' => $daysYellow,
                'days_red_min' => $daysRed,
                'high_risks_yellow_min' => $riskYellow,
                'high_risks_red_min' => $riskRed,
                'client_incidents_yellow_min' => $incYellow,
                'client_incidents_red_min' => $incRed,
                'satisfaction_green_min' => $satGreen,
                'satisfaction_yellow_min' => $satYellow,
                'updated_by_id' => (string) $actor->getKey(),
                'updated_by_name' => $actor->name,
            ],
        );

        $this->audit->record(
            action: 'cmi.thresholds_updated',
            entityType: 'kpi_threshold',
            entityId: (string) $threshold->getKey(),
            actor: $actor,
            oldValues: $oldValues,
            newValues: $this->snapshot($threshold),
            request: $request,
        );

        return $threshold;
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(KpiThreshold $threshold): array
    {
        return [
            'cpi_green_min' => $threshold->cpi_green_min,
            'cpi_yellow_min' => $threshold->cpi_yellow_min,
            'spi_green_min' => $threshold->spi_green_min,
            'spi_yellow_min' => $threshold->spi_yellow_min,
            'days_yellow_min' => $threshold->days_yellow_min,
            'days_red_min' => $threshold->days_red_min,
            'high_risks_yellow_min' => $threshold->high_risks_yellow_min,
            'high_risks_red_min' => $threshold->high_risks_red_min,
            'client_incidents_yellow_min' => $threshold->client_incidents_yellow_min,
            'client_incidents_red_min' => $threshold->client_incidents_red_min,
            'satisfaction_green_min' => $threshold->satisfaction_green_min,
            'satisfaction_yellow_min' => $threshold->satisfaction_yellow_min,
        ];
    }
}
