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
        $isFree = $plan->isFree();

        return new self(
            is_free: $isFree,
            can_buy_online: false,
            offers: $isFree ? [] : self::offers(self::kopecks($plan->price), self::kopecks($plan->yearlyMonthlyPrice())),
        );
    }

    /**
     * @return list<TariffOfferData>
     */
    private static function offers(int $monthly, int $yearly): array
    {
        $offers = [];

        if ($monthly > 0) {
            $offers[] = new TariffOfferData(TariffPeriod::MONTH, self::rubles($monthly), null);
        }

        if ($yearly > 0) {
            $offers[] = new TariffOfferData(TariffPeriod::YEAR, self::rubles($yearly), self::discount($monthly, $yearly));
        }

        return $offers;
    }

    /**
     * Rounds down, so the page never promises more than the prices give.
     */
    private static function discount(int $monthly, int $yearly): ?int
    {
        if ($yearly >= $monthly) {
            return null;
        }

        return intdiv(($monthly - $yearly) * 100, $monthly) ?: null;
    }

    private static function kopecks(?MoneyValueObject $price): int
    {
        return (int) $price?->getMoney()->getAmount();
    }

    private static function rubles(int $kopecks): float
    {
        return MoneyValueObject::fromCents($kopecks)->toFloat();
    }
}
