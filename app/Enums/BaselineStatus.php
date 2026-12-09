<?php

declare(strict_types=1);

namespace App\Enums;

enum BaselineStatus: string
{
    case Borrador = 'borrador';
    case Aprobada = 'aprobada';

    public function label(): string
    {
        return match ($this) {
            self::Borrador => 'Borrador (editable)',
            self::Aprobada => 'Aprobada (línea base congelada)',
        };
    }
}
