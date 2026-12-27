<?php

declare(strict_types=1);

namespace App\Enums;

enum RoleType: string
{
    case SUPER_ADMIN = 'super-admin';
    case ADMIN = 'admin';
    case MODERATOR = 'moderator';
    case USER = 'user';

    /**
     * @return array<int,string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Administrators may create other roles, those are shown by their names.
     */
    public static function labelOf(string $name): string
    {
        return self::tryFrom($name)?->label() ?? $name;
    }

    /**
     * Get roles that admin can assign
     *
     * @return array<int,string>
     */
    public static function adminAssignable(): array
    {
        return [
            self::MODERATOR->value,
            self::USER->value,
        ];
    }

    /**
     * @return array<int,string>
     */
    public static function superAdminAssignable(): array
    {
        return self::values();
    }

    public function label(): string
    {
        return match ($this) {
            self::SUPER_ADMIN => 'Суперадминистратор',
            self::ADMIN => 'Администратор',
            self::MODERATOR => 'Модератор',
            self::USER => 'Пользователь',
        };
    }
}
