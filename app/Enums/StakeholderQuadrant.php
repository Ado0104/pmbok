<?php

declare(strict_types=1);

namespace App\Enums;

enum StakeholderQuadrant: string
{
    case GestionarCerca = 'gestionar_cerca';
    case MantenerSatisfecho = 'mantener_satisfecho';
    case MantenerInformado = 'mantener_informado';
    case Monitorear = 'monitorear';

    public static function fromLevels(PowerInterestLevel $power, PowerInterestLevel $interest): self
    {
        return match ([$power, $interest]) {
            [PowerInterestLevel::Alto, PowerInterestLevel::Alto] => self::GestionarCerca,
            [PowerInterestLevel::Alto, PowerInterestLevel::Bajo] => self::MantenerSatisfecho,
            [PowerInterestLevel::Bajo, PowerInterestLevel::Alto] => self::MantenerInformado,
            [PowerInterestLevel::Bajo, PowerInterestLevel::Bajo] => self::Monitorear,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::GestionarCerca => 'Gestionar de cerca',
            self::MantenerSatisfecho => 'Mantener satisfecho',
            self::MantenerInformado => 'Mantener informado',
            self::Monitorear => 'Monitorear',
        };
    }

    public function guidance(): string
    {
        return match ($this) {
            self::GestionarCerca => 'Alto poder · Alto interés — Involucramiento activo y comunicación continua.',
            self::MantenerSatisfecho => 'Alto poder · Bajo interés — Reportes ejecutivos y atención a expectativas clave.',
            self::MantenerInformado => 'Bajo poder · Alto interés — Información periódica de avances y cambios.',
            self::Monitorear => 'Bajo poder · Bajo interés — Seguimiento general con esfuerzo moderado.',
        };
    }
}
