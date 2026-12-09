<?php

declare(strict_types=1);

namespace App\Enums;

enum ChangeRequestStatus: string
{
    case Pendiente = 'pendiente';
    case Aprobada = 'aprobada';
    case Rechazada = 'rechazada';

    public function label(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente de revisión PMO',
            self::Aprobada => 'Aprobada (línea base actualizada)',
            self::Rechazada => 'Rechazada',
        };
    }
}
