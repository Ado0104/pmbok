<?php

declare(strict_types=1);

namespace App\Enums;

enum UserRole: string
{
    case Superadmin = 'superadmin';
    case Administrador = 'administrador';

    public function label(): string
    {
        return match ($this) {
            self::Superadmin => 'Superadmin (Líder PMO)',
            self::Administrador => 'Administrador (Gerente de proyecto)',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $role): string => $role->value, self::cases());
    }
}
