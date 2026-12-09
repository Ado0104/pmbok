<?php

declare(strict_types=1);

namespace App\Enums;

enum IncidentStatus: string
{
    case Abierto = 'abierto';
    case EnAtencion = 'en_atencion';
    case Resuelto = 'resuelto';
    case Cerrado = 'cerrado';

    public function label(): string
    {
        return match ($this) {
            self::Abierto => 'Abierto',
            self::EnAtencion => 'En atención',
            self::Resuelto => 'Resuelto',
            self::Cerrado => 'Cerrado',
        };
    }

    public function isOpen(): bool
    {
        return match ($this) {
            self::Abierto, self::EnAtencion => true,
            self::Resuelto, self::Cerrado => false,
        };
    }
}
