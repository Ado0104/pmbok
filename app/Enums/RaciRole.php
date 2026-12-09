<?php

declare(strict_types=1);

namespace App\Enums;

enum RaciRole: string
{
    case Responsible = 'R';
    case Accountable = 'A';
    case Consulted = 'C';
    case Informed = 'I';

    public function label(): string
    {
        return match ($this) {
            self::Responsible => 'R — Responsable (ejecuta)',
            self::Accountable => 'A — Aprobador (rinde cuentas)',
            self::Consulted => 'C — Consultado',
            self::Informed => 'I — Informado',
        };
    }
}
