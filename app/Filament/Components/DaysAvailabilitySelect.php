<?php

declare(strict_types=1);

namespace App\Filament\Components;

use App\Enums\Weekday;
use Filament\Forms\Components\Select;
use Override;

class DaysAvailabilitySelect extends Select
{
    #[Override]
    public static function make(?string $name = 'days_availability'): static
    {
        return parent::make($name)
            ->multiple()
            ->options(Weekday::options())
            ->formatStateUsing(fn (mixed $state): array => self::normalizeDays($state));
    }

    /**
     * Older promos store weekday labels instead of codes, so convert them to the codes used by the options.
     *
     * @return list<mixed>
     */
    private static function normalizeDays(mixed $state): array
    {
        if (! is_array($state)) {
            return [];
        }

        $codesByLabel = array_flip(Weekday::options());

        return array_values(array_map(
            fn (mixed $day): mixed => is_string($day) ? ($codesByLabel[$day] ?? $day) : $day,
            $state,
        ));
    }
}
