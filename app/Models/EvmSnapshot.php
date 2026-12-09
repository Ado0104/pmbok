<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\HealthSignal;
use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Relations\BelongsTo;

/**
 * Medición de Valor Ganado (EVM) a una fecha de corte contra línea base vigente.
 *
 * @property string $id
 * @property string $project_id
 * @property string $cutoff_date
 * @property int $baseline_version
 * @property float $bac
 * @property float $planned_percent
 * @property float $earned_percent
 * @property float $pv
 * @property float $ev
 * @property float $ac
 * @property float $cv
 * @property float $sv
 * @property float $cpi
 * @property float $spi
 * @property float $eac
 * @property float $etc
 * @property float $vac
 * @property HealthSignal $cost_signal
 * @property HealthSignal $schedule_signal
 * @property HealthSignal $overall_signal
 * @property string|null $notes
 * @property string $recorded_by_id
 */
class EvmSnapshot extends Model
{
    protected $connection = 'mongodb';

    protected $collection = 'evm_snapshots';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'project_id',
        'cutoff_date',
        'baseline_version',
        'bac',
        'planned_percent',
        'earned_percent',
        'pv',
        'ev',
        'ac',
        'cv',
        'sv',
        'cpi',
        'spi',
        'eac',
        'etc',
        'vac',
        'cost_signal',
        'schedule_signal',
        'overall_signal',
        'notes',
        'recorded_by_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'baseline_version' => 'integer',
            'bac' => 'float',
            'planned_percent' => 'float',
            'earned_percent' => 'float',
            'pv' => 'float',
            'ev' => 'float',
            'ac' => 'float',
            'cv' => 'float',
            'sv' => 'float',
            'cpi' => 'float',
            'spi' => 'float',
            'eac' => 'float',
            'etc' => 'float',
            'vac' => 'float',
            'cost_signal' => HealthSignal::class,
            'schedule_signal' => HealthSignal::class,
            'overall_signal' => HealthSignal::class,
        ];
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id', '_id');
    }
}
