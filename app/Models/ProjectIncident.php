<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\IncidentOrigin;
use App\Enums\IncidentPriority;
use App\Enums\IncidentStatus;
use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Relations\BelongsTo;

/**
 * Incidente registrado durante la ejecución del proyecto.
 *
 * @property string $id
 * @property string $project_id
 * @property string $code
 * @property string $title
 * @property string|null $description
 * @property IncidentPriority $priority
 * @property IncidentOrigin $origin
 * @property IncidentStatus $status
 * @property string $assignee_name
 * @property string|null $resolution
 * @property string|null $resolved_at
 */
class ProjectIncident extends Model
{
    protected $connection = 'mongodb';

    protected $collection = 'project_incidents';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'project_id',
        'code',
        'title',
        'description',
        'priority',
        'origin',
        'status',
        'assignee_name',
        'resolution',
        'resolved_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'priority' => IncidentPriority::class,
            'origin' => IncidentOrigin::class,
            'status' => IncidentStatus::class,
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
