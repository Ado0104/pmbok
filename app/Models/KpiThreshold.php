<?php

declare(strict_types=1);

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

/**
 * Configuración global de umbrales de semáforo y metas KPI del CMI.
 *
 * @property string $id
 * @property string $key
 * @property float $cpi_green_min
 * @property float $cpi_yellow_min
 * @property float $spi_green_min
 * @property float $spi_yellow_min
 * @property int $days_yellow_min
 * @property int $days_red_min
 * @property int $high_risks_yellow_min
 * @property int $high_risks_red_min
 * @property int $client_incidents_yellow_min
 * @property int $client_incidents_red_min
 * @property float $satisfaction_green_min
 * @property float $satisfaction_yellow_min
 * @property string|null $updated_by_id
 * @property string|null $updated_by_name
 */
class KpiThreshold extends Model
{
    protected $connection = 'mongodb';

    protected $table = 'kpi_thresholds';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'key',
        'cpi_green_min',
        'cpi_yellow_min',
        'spi_green_min',
        'spi_yellow_min',
        'days_yellow_min',
        'days_red_min',
        'high_risks_yellow_min',
        'high_risks_red_min',
        'client_incidents_yellow_min',
        'client_incidents_red_min',
        'satisfaction_green_min',
        'satisfaction_yellow_min',
        'updated_by_id',
        'updated_by_name',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cpi_green_min' => 'float',
            'cpi_yellow_min' => 'float',
            'spi_green_min' => 'float',
            'spi_yellow_min' => 'float',
            'days_yellow_min' => 'integer',
            'days_red_min' => 'integer',
            'high_risks_yellow_min' => 'integer',
            'high_risks_red_min' => 'integer',
            'client_incidents_yellow_min' => 'integer',
            'client_incidents_red_min' => 'integer',
            'satisfaction_green_min' => 'float',
            'satisfaction_yellow_min' => 'float',
        ];
    }
}
