<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PowerInterestLevel;
use App\Enums\StakeholderQuadrant;
use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $project_id
 * @property string $name
 * @property string $role
 * @property string|null $organization
 * @property PowerInterestLevel $power_level
 * @property PowerInterestLevel $interest_level
 * @property string $engagement_strategy
 * @property string|null $contact_info
 */
class Stakeholder extends Model
{
    protected $connection = 'mongodb';

    protected $collection = 'stakeholders';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'project_id',
        'name',
        'role',
        'organization',
        'power_level',
        'interest_level',
        'engagement_strategy',
        'contact_info',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'power_level' => PowerInterestLevel::class,
            'interest_level' => PowerInterestLevel::class,
        ];
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id', '_id');
    }

    public function quadrant(): StakeholderQuadrant
    {
        return StakeholderQuadrant::fromLevels($this->power_level, $this->interest_level);
    }
}
