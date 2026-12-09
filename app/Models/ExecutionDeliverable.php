<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DeliverableAcceptanceStatus;
use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Relations\BelongsTo;

/**
 * Entregable operativo presentado al cliente durante la fase de Ejecución.
 *
 * @property string $id
 * @property string $project_id
 * @property string $code
 * @property string $title
 * @property string|null $description
 * @property string|null $acceptance_criteria
 * @property DeliverableAcceptanceStatus $status
 * @property string|null $submitted_at
 * @property string|null $client_name
 * @property string|null $accepted_at
 * @property string|null $last_rejection_reason
 * @property list<array<string, mixed>>|null $review_history
 */
class ExecutionDeliverable extends Model
{
    protected $connection = 'mongodb';

    protected $collection = 'execution_deliverables';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'project_id',
        'code',
        'title',
        'description',
        'acceptance_criteria',
        'status',
        'submitted_at',
        'client_name',
        'accepted_at',
        'last_rejection_reason',
        'review_history',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => DeliverableAcceptanceStatus::class,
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
