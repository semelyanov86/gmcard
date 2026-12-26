<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\TariffPeriod;
use App\Models\TariffPromoCode;
use Spatie\LaravelData\Data;

/**
 * Price of a tariff plan for one user, in kopecks.
 */
final class TariffQuoteData extends Data
{
    /**
     * @param  TariffPeriod|null  $period  Null when the plan is free or has no price
     * @param  int|null  $fullTotal  For the whole period without the promo code, null when the plan has no price
     * @param  int|null  $total  What the user has to pay for the whole period
     */
    public function __construct(
        public ?TariffPeriod $period,
        public ?int $fullTotal,
        public ?int $total,
        public ?TariffPromoCode $promoCode = null,
    ) {}
}
