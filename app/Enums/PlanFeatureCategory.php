<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Values of plan_features.category: where the plans page shows a feature.
 */
enum PlanFeatureCategory: string
{
    case INCLUDED = 'included';
    case DETAILED = 'detailed';

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return array_column(
            array_map(static fn (self $category): array => [$category->value, $category->label()], self::cases()),
            1,
            0,
        );
    }

    public function label(): string
    {
        return match ($this) {
            self::INCLUDED => 'Список «Что входит»',
            self::DETAILED => 'Таблица сравнения',
        };
    }
}
