<?php

declare(strict_types=1);

namespace App\Enums;

enum HealthSignal: string
{
    case Verde = 'verde';
    case Amarillo = 'amarillo';
    case Rojo = 'rojo';

    public function label(): string
    {
        return match ($this) {
            self::Verde => 'Saludable (Verde)',
            self::Amarillo => 'En alerta (Amarillo)',
            self::Rojo => 'Crítico (Rojo)',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Verde => 'Verde',
            self::Amarillo => 'Amarillo',
            self::Rojo => 'Rojo',
        };
    }

    public function severity(): int
    {
        return match ($this) {
            self::Rojo => 3,
            self::Amarillo => 2,
            self::Verde => 1,
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Verde => 'bg-emerald-100 text-emerald-900 border-emerald-300',
            self::Amarillo => 'bg-amber-100 text-amber-950 border-amber-300',
            self::Rojo => 'bg-red-100 text-red-900 border-red-300',
        };
    }
}
