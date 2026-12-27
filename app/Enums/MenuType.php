<?php

declare(strict_types=1);

namespace App\Enums;

enum MenuType: string
{
    case NAVBAR = 'navbar';
    case SIDEBAR = 'sidebar';
    case PROMO_SIDEBAR = 'promo_sidebar';

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return array_combine(
            array_column(self::cases(), 'value'),
            array_map(static fn (self $type): string => $type->getLabel(), self::cases()),
        );
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::NAVBAR => 'Верхнее меню',
            self::SIDEBAR => 'Боковое меню',
            self::PROMO_SIDEBAR => 'Боковое меню акций',
        };
    }
}
