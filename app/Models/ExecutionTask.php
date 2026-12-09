<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TaskStatus;
use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Relations\BelongsTo;

/**
 * Tarea de ejecución en tablero Kanban con horas y costos reales (AC).
 *
 * @property string $id
 * @property string $project_id
 * @property string $code
 * @property string $title
 * @property string|null $description
 * @property string $assignee_name
 * @property TaskStatus $status
 * @property int $progress_percent
 * @property string|null $start_date
 * @property string|null $due_date
 * @property string|null $scope_item_code
 * @property string|null $schedule_activity_code
 * @property float $estimated_cost
 * @property float $actual_hours
 * @property float $actual_cost
 * @property list<array<string, mixed>>|null $work_logs
 */
class ExecutionTask extends Model
{
    protected $connection = 'mongodb';

    protected $collection = 'execution_tasks';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'project_id',
        'code',
        'title',
        'description',
        'assignee_name',
        'status',
        'progress_percent',
        'start_date',
        'due_date',
        'scope_item_code',
        'schedule_activity_code',
        'estimated_cost',
        'actual_hours',
        'actual_cost',
        'work_logs',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => TaskStatus::class,
            'progress_percent' => 'integer',
            'estimated_cost' => 'float',
            'actual_hours' => 'float',
            'actual_cost' => 'float',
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
