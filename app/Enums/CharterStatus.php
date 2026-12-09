<?php

declare(strict_types=1);

namespace App\Enums;

enum CharterStatus: string
{
    case Borrador = 'borrador';
    case Aprobada = 'aprobada';

    public function label(): string
    {
        return match ($this) {
            self::Borrador => 'Borrador',
            self::Aprobada => 'Aprobada por el sponsor',
        };
    }
}
