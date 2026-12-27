<?php

declare(strict_types=1);

namespace App\Filament\Resources\Promos\Schemas;

use App\Providers\Configurables\PanelDates;
use App\Models\Promo;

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
        return $promo->started_at === null ? null : 'с ' . PanelDates::day($promo->started_at);
    }

    public static function describeEnd(Promo $promo): ?string
    {
        return $promo->started_at === null || $promo->available_till === null ? null : 'до ' . PanelDates::day($promo->available_till);
    }
}
