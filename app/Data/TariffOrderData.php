<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\TariffPeriod;
use Spatie\LaravelData\Data;

/**
 * What a user chooses in the request for a tariff plan.
 */
final class TariffOrderData extends Data
{
    /**
     * @param  TariffPeriod|null  $period  Null for a plan without a price
     * @param  string|null  $promoCode  Upper case
     */
    public function __construct(
        public ?TariffPeriod $period,
        public ?string $promoCode = null,
    ) {}
}
