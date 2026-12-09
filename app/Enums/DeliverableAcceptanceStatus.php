<?php

declare(strict_types=1);

namespace App\Enums;

enum DeliverableAcceptanceStatus: string
{
    case EnTrabajo = 'en_trabajo';
    case Presentado = 'presentado';
    case Aceptado = 'aceptado';

    public function label(): string
    {
        return match ($this) {
            self::EnTrabajo => 'En trabajo',
            self::Presentado => 'Presentado al cliente',
            self::Aceptado => 'Aceptado por el cliente',
        };
    }
}
