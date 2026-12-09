<?php

declare(strict_types=1);

namespace App\Enums;

enum PowerInterestLevel: string
{
    case Alto = 'alto';
    case Bajo = 'bajo';

    public function label(): string
    {
        return match ($this) {
            self::Alto => 'Alto',
            self::Bajo => 'Bajo',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $level): string => $level->value, self::cases());
    }
}
