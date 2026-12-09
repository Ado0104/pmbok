<?php

declare(strict_types=1);

namespace App\Enums;

enum RiskStatus: string
{
    case Identificado = 'identificado';
    case Mitigado = 'mitigado';
    case Materializado = 'materializado';
    case Cerrado = 'cerrado';

    public function label(): string
    {
        return match ($this) {
            self::Identificado => 'Identificado (activo)',
            self::Mitigado => 'Mitigado / controlado',
            self::Materializado => 'Materializado',
            self::Cerrado => 'Cerrado',
        };
    }

    public function isOpen(): bool
    {
        return match ($this) {
            self::Identificado, self::Materializado => true,
            self::Mitigado, self::Cerrado => false,
        };
    }
}
