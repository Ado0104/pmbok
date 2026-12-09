<?php

declare(strict_types=1);

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

/**
 * @property string $id
 * @property string $phase
 * @property int $order
 * @property string $name
 * @property array<int, array{
 *     code: string,
 *     title: string,
 *     description: string,
 *     pmbok_domains: list<string>,
 *     required: bool
 * }> $deliverables
 */
class PhaseTemplate extends Model
{
    protected $connection = 'mongodb';

    protected $collection = 'phase_templates';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'phase',
        'order',
        'name',
        'deliverables',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'order' => 'integer',
        ];
    }
}
