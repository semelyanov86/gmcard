<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Promo;
use Illuminate\Console\Command;

/**
 * Lists the promos whose hours were stored by the release that lost their start. Changes nothing.
 */
final class PromoScheduleReport extends Command
{
    private const string LOST_START = 'Известно только окончание, начало потеряно';

    private const string DAYS_ONLY = 'Дни выбраны, были ли указаны часы, неизвестно';

    private const string NOTHING_KNOWN = 'Неизвестно, было ли расписание включено';

    protected $signature = 'promo:schedule-report';

    protected $description = 'List promos whose hours cannot be read for certain';

    public function handle(): int
    {
        $ids = [self::LOST_START => [], self::DAYS_ONLY => [], self::NOTHING_KNOWN => []];

        $promos = Promo::query()
            ->select(['id', 'days_availability', 'available_to', 'daily_start_time', 'daily_end_time'])
            ->whereNotNull('available_to')
            ->lazyById();

        foreach ($promos as $promo) {
            $schedule = $promo->schedule();

            if ($schedule->hasUnknownStart()) {
                $ids[self::LOST_START][] = $promo->id;
            } elseif ($schedule->end === null) {
                $ids[$schedule->days === [] ? self::NOTHING_KNOWN : self::DAYS_ONLY][] = $promo->id;
            }
        }

        $this->table(['Состояние', 'Акций', 'ID'], array_map(
            static fn (string $state, array $promoIds): array => [$state, count($promoIds), implode(', ', $promoIds)],
            array_keys($ids),
            $ids,
        ));

        return self::SUCCESS;
    }
}
