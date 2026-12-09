<?php

declare(strict_types=1);

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Relations\BelongsTo;

/**
 * Lección aprendida registrada durante el ciclo de vida del proyecto.
 *
 * @property string $id
 * @property string $project_id
 * @property string $phase
 * @property string $category
 * @property string $situation
 * @property string $lesson
 * @property string $recommendation
 * @property string $author_name
 * @property string $recorded_by_id
 */
class LessonLearned extends Model
{
    protected $connection = 'mongodb';

    protected $collection = 'lessons_learned';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'project_id',
        'phase',
        'category',
        'situation',
        'lesson',
        'recommendation',
        'author_name',
        'recorded_by_id',
    ];

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id', '_id');
    }
}
