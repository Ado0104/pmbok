<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;

/**
 * @property string $id
 * @property string $email
 * @property string $token
 * @property Carbon $created_at
 */
class PasswordResetToken extends Model
{
    protected $connection = 'mongodb';

    protected $collection = 'password_reset_tokens';

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'email',
        'token',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }
}
