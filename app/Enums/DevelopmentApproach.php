<?php

declare(strict_types=1);

namespace App\Enums;

enum DevelopmentApproach: string
{
    case Predictivo = 'predictivo';
    case Agil = 'agil';
    case Hibrido = 'hibrido';

    public function label(): string
    {
        return match ($this) {
            self::Predictivo => 'Predictivo (cascada / EDT)',
            self::Agil => 'Ágil (iterativo / Backlog)',
            self::Hibrido => 'Híbrido (EDT + Backlog)',
        };
    }

    public function scopeArtifactLabel(): string
    {
        return match ($this) {
            self::Predictivo => 'Estructura de Desglose del Trabajo (EDT / WBS)',
            self::Agil => 'Backlog priorizado de producto',
            self::Hibrido => 'EDT de alto nivel + Backlog priorizado',
        };
    }
}
