<?php

declare(strict_types=1);

namespace App\Filament\Components;

use App\Enums\Weekday;
use Filament\Tables\Columns\TextColumn;

final class DaysAvailabilityColumn
{
    public static function make(string $name = 'days_availability'): TextColumn
    {
        return TextColumn::make($name)
            ->label('Days availability')
            ->formatStateUsing(fn (string $state): string => Weekday::options()[$state] ?? $state);
    }
}
