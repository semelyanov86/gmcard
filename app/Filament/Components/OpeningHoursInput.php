<?php

declare(strict_types=1);

namespace App\Filament\Components;

use App\Enums\Weekday;
use Filament\Forms\Components\KeyValue;
use Illuminate\Database\Eloquent\Model;

/**
 * Hours by days, for example "пн-пт" → "10:00-20:00".
 */
final class OpeningHoursInput
{
    public static function make(string $name = 'opening_hours'): KeyValue
    {
        return TextMapInput::make($name, lineTitle: 'часы работы')
            ->keyLabel('Дни')
            ->keyPlaceholder('пн-пт')
            ->valueLabel('Часы')
            ->valuePlaceholder('10:00-20:00')
            ->addActionLabel('Добавить дни')
            ->formatStateUsing(static fn (mixed $state, ?Model $record): array => self::inOrderOfWeek(
                TextMapInput::toMap($record?->getAttribute($name) ?? $state, 'часы работы'),
            ));
    }

    /**
     * MySQL keeps the keys of JSON in its own order.
     *
     * @param  array<string, string>  $hours
     * @return array<string, string>
     */
    private static function inOrderOfWeek(array $hours): array
    {
        $week = array_values(Weekday::options());
        $position = static function (string $days) use ($week): int {
            $day = array_search(mb_strtolower(mb_substr($days, 0, 2)), $week, true);

            return is_int($day) ? $day : count($week);
        };
        uksort($hours, static fn (string $first, string $second): int => $position($first) <=> $position($second));

        return $hours;
    }
}
