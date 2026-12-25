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
            ->options(Weekday::options());
    }
}
