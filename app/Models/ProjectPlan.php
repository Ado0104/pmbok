<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\BaselineStatus;
use App\Enums\DevelopmentApproach;
use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Relations\BelongsTo;

/**
 * Plan integral del proyecto (enfoque, EDT/backlog, cronograma, presupuesto, RACI, comunicaciones y calidad).
 *
 * @property string $id
 * @property string $project_id
 * @property DevelopmentApproach|null $development_approach
 * @property string|null $approach_rationale
 * @property list<array<string, mixed>>|null $scope_items
 * @property list<array<string, mixed>>|null $schedule_activities
 * @property list<array<string, mixed>>|null $budget_items
 * @property list<array<string, mixed>>|null $raci_entries
 * @property list<array<string, mixed>>|null $communication_plans
 * @property list<array<string, mixed>>|null $quality_criteria
 * @property BaselineStatus $baseline_status
 * @property int $current_baseline_version
 * @property string|null $baseline_approved_at
 * @property string|null $baseline_approved_by_id
 * @property string|null $baseline_approval_comment
 */
class ProjectPlan extends Model
{
    protected $connection = 'mongodb';

    protected $collection = 'project_plans';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'project_id',
        'development_approach',
        'approach_rationale',
        'scope_items',
        'schedule_activities',
        'budget_items',
        'raci_entries',
        'communication_plans',
        'quality_criteria',
        'baseline_status',
        'current_baseline_version',
        'baseline_approved_at',
        'baseline_approved_by_id',
        'baseline_approval_comment',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'development_approach' => DevelopmentApproach::class,
            'baseline_status' => BaselineStatus::class,
            'current_baseline_version' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id', '_id');
    }

    public function isFrozen(): bool
    {
        return $this->baseline_status === BaselineStatus::Aprobada;
    }

    public function totalBudgetAtCompletion(): float
    {
        $total = 0.0;
        foreach ($this->budget_items ?? [] as $item) {
            $total += (float) ($item['planned_amount'] ?? 0.0);
        }

        return round($total, 2);
    }
}
