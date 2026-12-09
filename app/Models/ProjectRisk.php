<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\RiskStatus;
use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Relations\BelongsTo;

/**
 * Riesgo del proyecto con severidad calculada (probabilidad x impacto).
 *
 * @property string $id
 * @property string $project_id
 * @property string $code
 * @property string $title
 * @property string|null $description
 * @property string $category
 * @property int $probability
 * @property int $impact
 * @property int $severity
 * @property string $response_strategy
 * @property string $owner_name
 * @property string|null $triggers
 * @property RiskStatus $status
 */
class ProjectRisk extends Model
{
    protected $connection = 'mongodb';

    protected $collection = 'project_risks';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'project_id',
        'code',
        'title',
        'description',
        'category',
        'probability',
        'impact',
        'severity',
        'response_strategy',
        'owner_name',
        'triggers',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'probability' => 'integer',
            'impact' => 'integer',
            'severity' => 'integer',
            'status' => RiskStatus::class,
        ];
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id', '_id');
    }

    public static function calculateSeverity(int $probability, int $impact): int
    {
        return max(1, $probability) * max(1, $impact);
    }

    public function severityBand(): string
    {
        return match (true) {
            $this->severity >= 16 => 'Crítico',
            $this->severity >= 10 => 'Alto',
            $this->severity >= 5 => 'Medio',
            default => 'Bajo',
        };
    }

    public function isHighSeverity(): bool
    {
        return $this->severity >= 10;
    }
}
