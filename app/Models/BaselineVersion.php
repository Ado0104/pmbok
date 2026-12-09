<?php

declare(strict_types=1);

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Relations\BelongsTo;

/**
 * Snapshot inmutable de las líneas base de alcance, cronograma y costo por versión.
 *
 * @property string $id
 * @property string $project_id
 * @property int $version
 * @property string $reason
 * @property string $approved_by_id
 * @property string $approved_at
 * @property string|null $change_request_id
 * @property array<string, mixed> $scope_snapshot
 * @property array<string, mixed> $schedule_snapshot
 * @property array<string, mixed> $cost_snapshot
 */
class BaselineVersion extends Model
{
    protected $connection = 'mongodb';

    protected $collection = 'baseline_versions';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'project_id',
        'version',
        'reason',
        'approved_by_id',
        'approved_at',
        'change_request_id',
        'scope_snapshot',
        'schedule_snapshot',
        'cost_snapshot',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'version' => 'integer',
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
