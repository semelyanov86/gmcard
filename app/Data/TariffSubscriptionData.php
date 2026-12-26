<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\TariffPeriod;
use App\Models\TariffPlan;
use App\ValueObjects\MoneyValueObject;
use Spatie\LaravelData\Data;

/**
 * Price of the plan itself. Prices of placing a promo are separate fields of TariffPlanData.
 */
final class TariffSubscriptionData extends Data
{
    /**
     * @param  bool  $can_buy_online  Always false: a user leaves a request and an administrator changes the plan
     * @param  list<TariffOfferData>  $offers  Empty when the plan is free or its price is not set
     */
    public function __construct(
        public bool $is_free,
        public bool $can_buy_online,
        public array $offers,
    ) {}

    public static function fromModel(TariffPlan $plan): self
    {
        return new self(
            is_free: $plan->isFree(),
            can_buy_online: false,
            offers: array_map(static fn (TariffPeriod $period): TariffOfferData => self::offer($plan, $period), $plan->soldPeriods()),
        );
    }

    private static function offer(TariffPlan $plan, TariffPeriod $period): TariffOfferData
    {
        $price = $plan->monthlyPriceFor($period) ?? 0;

        return new TariffOfferData(
            period: $period,
            monthly_price: MoneyValueObject::fromCents($price)->toFloat(),
            discount_percent: self::discount($plan->monthlyPriceFor(TariffPeriod::MONTH) ?? 0, $price),
        );
    }

    /**
     * Rounds down, so the page never promises more than the prices give.
     */
    private static function discount(int $singleMonth, int $price): ?int
    {
        if ($price >= $singleMonth) {
            return null;
        }

        return intdiv(($singleMonth - $price) * 100, $singleMonth) ?: null;
    }
}
