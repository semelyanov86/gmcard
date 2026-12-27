<?php

declare(strict_types=1);

namespace App\Providers\Configurables;

use Carbon\CarbonInterface;
use Filament\Schemas\Schema;
use Filament\Support\Facades\FilamentTimezone;
use Filament\Tables\Table;

/**
 * The admin panel shows and accepts the time of Moscow, while the database and the code stay in UTC. Fields and columns
 * with a time on the clock instead of a moment, as the hours of a promo, have to name the timezone of the application.
 */
final readonly class PanelDates implements ConfigurableInterface
{
    private const string TIMEZONE = 'Europe/Moscow';

    private const string DATE = 'd.m.Y';

    private const string TIME = 'H:i';

    public static function day(CarbonInterface $moment): string
    {
        return $moment->copy()->timezone(self::TIMEZONE)->format(self::DATE);
    }

    public static function moment(CarbonInterface $moment): string
    {
        return $moment->copy()->timezone(self::TIMEZONE)->format(self::DATE . ' ' . self::TIME);
    }

    public function enabled(): bool
    {
        return true;
    }

    public function configure(): void
    {
        FilamentTimezone::set(self::TIMEZONE);

        $useFormats = static fn (Table|Schema $container): Table|Schema => $container
            ->defaultDateDisplayFormat(self::DATE)
            ->defaultDateTimeDisplayFormat(self::DATE . ' ' . self::TIME)
            ->defaultTimeDisplayFormat(self::TIME);
        Table::configureUsing($useFormats);
        Schema::configureUsing($useFormats);
    }
}
