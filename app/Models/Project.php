<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Builder;
use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $code
 * @property string $name
 * @property string|null $description
 * @property string|null $sponsor_name
 * @property string $manager_id
 * @property ProjectStatus $status
 * @property ProjectPhase $current_phase
 * @property string|null $planned_start_date
 * @property string|null $planned_end_date
 * @property float|null $budget_preliminary
 * @property array<string, array<string, mixed>>|null $phases
 * @property array<int, array<string, mixed>>|null $phase_transitions
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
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
        'sponsor_name',
        'manager_id',
        'status',
        'current_phase',
        'planned_start_date',
        'planned_end_date',
        'budget_preliminary',
        'phases',
        'phase_transitions',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ProjectStatus::class,
            'current_phase' => ProjectPhase::class,
            'budget_preliminary' => 'float',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id', '_id');
    }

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

    /**
     * Aplica filtros de portafolio por búsqueda, fase, gerente y estado.
     *
     * @param  Builder<Project>  $query
     * @param  array{search?: string|null, phase?: string|null, status?: string|null, manager_id?: string|null}  $filters
     * @return Builder<Project>
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        if (! empty($filters['search'])) {
            $term = preg_quote(trim((string) $filters['search']), '/');
            $query->where(static function ($sub) use ($term): void {
                $sub->where('code', 'regexp', "/{$term}/i")
                    ->orWhere('name', 'regexp', "/{$term}/i");
            });
        }

        if (! empty($filters['phase'])) {
            $query->where('current_phase', (string) $filters['phase']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', (string) $filters['status']);
        }

        if (! empty($filters['manager_id'])) {
            $query->where('manager_id', (string) $filters['manager_id']);
        }

        return $query;
    }
}
