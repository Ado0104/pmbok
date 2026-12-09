<?php

declare(strict_types=1);

namespace App\Enums;

enum IncidentOrigin: string
{
    case Interno = 'interno';
    case Cliente = 'cliente';

    public function label(): string
    {
        return match ($this) {
            self::Interno => 'Interno del equipo',
            self::Cliente => 'Reportado por cliente / interesado',
        };
    }
}
