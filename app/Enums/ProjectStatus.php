<?php

declare(strict_types=1);

namespace App\Enums;

enum ProjectStatus: string
{
    case Activo = 'activo';
    case EnPausa = 'en_pausa';
    case Cerrado = 'cerrado';

    public function label(): string
    {
        return match ($this) {
            self::Activo => 'Activo',
            self::EnPausa => 'En pausa',
            self::Cerrado => 'Cerrado',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $status): string => $status->value, self::cases());
    }
}
