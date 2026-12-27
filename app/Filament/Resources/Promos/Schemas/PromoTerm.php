<?php

declare(strict_types=1);

namespace App\Filament\Resources\Promos\Schemas;

use App\Models\Promo;
use Carbon\CarbonImmutable;
use Filament\Support\Facades\FilamentTimezone;

/**
 * The days on which a promo is shown, in the time of the panel. The end means nothing without a start.
 */
final class PromoTerm
{
    public static function describe(Promo $promo): ?string
    {
        return $promo->started_at === null ? null : self::describeStart($promo) . ' ' . self::describeEnd($promo);
    }

    public static function describeStart(Promo $promo): ?string
    {
        return $promo->started_at === null ? null : 'с ' . self::toDay($promo->started_at);
    }

    public static function describeEnd(Promo $promo): ?string
    {
        return $promo->started_at === null || $promo->available_till === null ? null : 'до ' . self::toDay($promo->available_till);
    }

    private static function toDay(CarbonImmutable $moment): string
    {
        return $moment->timezone(FilamentTimezone::get())->format('d.m.Y');
    }
}
