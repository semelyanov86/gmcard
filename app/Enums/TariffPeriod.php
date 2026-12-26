<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Periods a tariff plan can be paid for.
 */
enum TariffPeriod: string
{
    case MONTH = 'month';
    case YEAR = 'year';

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            self::MONTH->value => self::MONTH->label(),
            self::YEAR->value => self::YEAR->label(),
        ];
    }

    public function label(): string
    {
        return match ($this) {
            self::MONTH => '1 месяц',
            self::YEAR => '1 год',
        };
    }

    public function months(): int
    {
        return match ($this) {
            self::MONTH => 1,
            self::YEAR => 12,
        };
    }
}
