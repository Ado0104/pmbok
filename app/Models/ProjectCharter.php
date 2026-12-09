<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CharterStatus;
use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $project_id
 * @property string $objective
 * @property string $business_justification
 * @property string $high_level_scope
 * @property float $preliminary_budget
 * @property string $preliminary_start_date
 * @property string $preliminary_end_date
 * @property string $sponsor_name
 * @property string|null $assumptions
 * @property string|null $constraints
 * @property CharterStatus $status
 * @property string|null $approved_by_sponsor_name
 * @property string|null $approved_at
 * @property string|null $approval_comment
 * @property string|null $recorded_by_id
 */
class ProjectCharter extends Model
{
    protected $connection = 'mongodb';

    protected $collection = 'project_charters';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'project_id',
        'objective',
        'business_justification',
        'high_level_scope',
        'preliminary_budget',
        'preliminary_start_date',
        'preliminary_end_date',
        'sponsor_name',
        'assumptions',
        'constraints',
        'status',
        'approved_by_sponsor_name',
        'approved_at',
        'approval_comment',
        'recorded_by_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => CharterStatus::class,
            'preliminary_budget' => 'float',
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
