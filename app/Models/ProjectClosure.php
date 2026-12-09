<?php

declare(strict_types=1);

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Relations\BelongsTo;

/**
 * Informe final y registro de cierre formal del proyecto.
 *
 * @property string $id
 * @property string $project_id
 * @property string $executive_summary
 * @property string $scope_comparison
 * @property string $schedule_comparison
 * @property string $cost_comparison
 * @property string $quality_comparison
 * @property int $client_satisfaction_score
 * @property string $lessons_consolidated
 * @property string|null $formal_acceptance_by
 * @property string $status
 * @property string|null $approved_by_id
 * @property string|null $approved_by_name
 * @property string|null $closed_at
 */
class ProjectClosure extends Model
{
    protected $connection = 'mongodb';

    protected $collection = 'project_closures';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'project_id',
        'executive_summary',
        'scope_comparison',
        'schedule_comparison',
        'cost_comparison',
        'quality_comparison',
        'client_satisfaction_score',
        'lessons_consolidated',
        'formal_acceptance_by',
        'status',
        'approved_by_id',
        'approved_by_name',
        'closed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'client_satisfaction_score' => 'integer',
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
