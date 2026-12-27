<?php

declare(strict_types=1);

namespace App\Services\Panel;

use Filament\Support\Facades\FilamentTimezone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;

/**
 * Totals of the last days for the charts.
 *
 * The days are those of the admin panel, and the database keeps UTC. Every database has its own functions for
 * timezones, so it only adds up the hours, and the hours are put into days here. The offset of Moscow has no minutes.
 */
final readonly class DailyTotals
{
    /**
     * @param  Builder<covariant Model>  $query
     * @param  literal-string  $dateColumn  Column with a moment in UTC
     * @param  literal-string  $value  What a row adds to its day, a column or a number
     * @return array<array-key, int> Total by day, "27.12" for example, from the oldest day to today
     */
    public function get(Builder $query, string $dateColumn, string $value = '1', int $days = PeriodComparison::DAYS): array
    {
        $timezone = FilamentTimezone::get();
        $firstDay = Date::now($timezone)->startOfDay()->subDays($days - 1)->toImmutable();
        $totals = [];

        for ($day = 0; $day < $days; $day++) {
            $totals[$firstDay->addDays($day)->format('d.m')] = 0;
        }

        // The text of a moment is cut to its hour, "2026-12-27 09". SQLite does not cut it, which gives only more rows.
        $hours = $query
            ->where($dateColumn, '>=', $firstDay->utc())
            ->where($dateColumn, '<', $firstDay->addDays($days)->utc())
            ->toBase()
            ->selectRaw('CAST(' . $dateColumn . ' AS CHAR(13)) AS hour_in_utc, SUM(' . $value . ') AS total')
            ->groupByRaw('CAST(' . $dateColumn . ' AS CHAR(13))')
            ->pluck('total', 'hour_in_utc');

        foreach ($hours as $hour => $total) {
            $moment = Date::createFromFormat('Y-m-d H', mb_substr((string) $hour, 0, 13), 'UTC');

            if ($moment !== null && is_numeric($total)) {
                $totals[$moment->setTimezone($timezone)->format('d.m')] += (int) $total;
            }
        }

        return $totals;
    }
}
