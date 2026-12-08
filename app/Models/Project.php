<?php

declare(strict_types=1);

namespace App\Models;

use MongoDB\Laravel\Eloquent\Builder;
use MongoDB\Laravel\Eloquent\Model;

/**
 * @property string $id
 * @property string $code
 * @property string $name
 * @property string|null $description
 * @property string $manager_id
 * @property string $status
 * @property string $current_phase
 */
class Project extends Model
{
    protected $connection = 'mongodb';

    protected $collection = 'projects';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'description',
        'manager_id',
        'status',
        'current_phase',
    ];

    /**
     * Filtra los proyectos visibles según el rol del usuario autenticado.
     *
     * @param  Builder<Project>  $query
     * @return Builder<Project>
     */
    public function scopeForUser(Builder $query, User $user): Builder
    {
        if ($user->isSuperadmin()) {
            return $query;
        }

        return $query->where('manager_id', (string) $user->getKey());
    }
}
