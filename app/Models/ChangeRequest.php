<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ChangeRequestStatus;
use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Relations\BelongsTo;

/**
 * Solicitud formal de cambio sobre alcance, cronograma o costo de línea base congelada.
 *
 * @property string $id
 * @property string $project_id
 * @property string $code
 * @property string $title
 * @property string $description
 * @property string $justification
 * @property string $impact_scope
 * @property int $impact_schedule_days
 * @property float $impact_cost
 * @property ChangeRequestStatus $status
 * @property string $requested_by_id
 * @property string $requested_by_name
 * @property string|null $decided_by_id
 * @property string|null $decided_by_name
 * @property string|null $decided_at
 * @property string|null $decision_comment
 * @property int|null $resulting_baseline_version
 */
class ChangeRequest extends Model
{
    protected $connection = 'mongodb';

    protected $collection = 'change_requests';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'project_id',
        'code',
        'title',
        'description',
        'justification',
        'impact_scope',
        'impact_schedule_days',
        'impact_cost',
        'status',
        'requested_by_id',
        'requested_by_name',
        'decided_by_id',
        'decided_by_name',
        'decided_at',
        'decision_comment',
        'resulting_baseline_version',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'impact_schedule_days' => 'integer',
            'impact_cost' => 'float',
            'status' => ChangeRequestStatus::class,
            'resulting_baseline_version' => 'integer',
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
