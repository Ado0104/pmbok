<?php

declare(strict_types=1);

namespace App\Enums;

enum TaskStatus: string
{
    case PorHacer = 'por_hacer';
    case EnProgreso = 'en_progreso';
    case EnRevision = 'en_revision';
    case Completada = 'completada';

    public function label(): string
    {
        return match ($this) {
            self::PorHacer => 'Por hacer',
            self::EnProgreso => 'En progreso',
            self::EnRevision => 'En revisión',
            self::Completada => 'Completada',
        };
    }

    /**
     * @return list<self>
     */
    public static function ordered(): array
    {
        return [
            self::PorHacer,
            self::EnProgreso,
            self::EnRevision,
            self::Completada,
        ];
    }
}
