<?php

declare(strict_types=1);

namespace App\Filament\Components\Filters;

use App\Providers\Configurables\PanelDates;
use Carbon\CarbonImmutable;
use Closure;
use Filament\Forms\Components\DatePicker;
use Filament\Support\Facades\FilamentTimezone;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\Indicator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;

/**
 * Records of the days from the first to the last one. The days are those of the panel, the database keeps UTC.
 */
final class PeriodFilter
{
    /**
     * @param  string  $column  Column with a moment in UTC
     */
    public static function make(string $column, string $label = 'Период'): Filter
    {
        return self::using($column, $label, static function (Builder $query, ?CarbonImmutable $from, ?CarbonImmutable $to) use ($column): void {
            $query
                ->when($from, static fn (Builder $query) => $query->where($column, '>=', $from))
                ->when($to, static fn (Builder $query) => $query->where($column, '<', $to));
        });
    }

    /**
     * @param  Closure(Builder<Model>, CarbonImmutable|null, CarbonImmutable|null): void  $apply  Receives the start of the first day and the end of the last one, which does not belong to the period
     */
    public static function using(string $name, string $label, Closure $apply): Filter
    {
        return Filter::make($name)
            ->schema([
                DatePicker::make('from')->label("{$label}, с"),
                DatePicker::make('until')->label("{$label}, по"),
            ])
            ->columns(2)
            ->query(static function (Builder $query, array $data) use ($apply): void {
                $apply($query, self::startOfDay($data['from'] ?? null), self::startOfDay($data['until'] ?? null)?->addDay());
            })
            ->indicateUsing(static function (array $data) use ($label): array {
                $indicators = [];

                foreach (['from' => 'с', 'until' => 'по'] as $field => $preposition) {
                    $day = self::startOfDay($data[$field] ?? null);

                    if ($day !== null) {
                        $indicators[] = Indicator::make("{$label}: {$preposition} " . PanelDates::day($day))->removeField($field);
                    }
                }

                return $indicators;
            });
    }

    private static function startOfDay(mixed $date): ?CarbonImmutable
    {
        return is_string($date) && $date !== '' && Date::canBeCreatedFromFormat(mb_substr($date, 0, 10), 'Y-m-d')
            ? CarbonImmutable::parse(mb_substr($date, 0, 10), FilamentTimezone::get())->utc()
            : null;
    }
}
