<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\TariffPeriod;
use Spatie\LaravelData\Data;

final class TariffOfferData extends Data
{
    /**
     * @param  float  $monthly_price  Rubles for one month of the period
     * @param  int|null  $discount_percent  Whole percent below the price of a single month
     */
    public function __construct(
        public TariffPeriod $period,
        public float $monthly_price,
        public ?int $discount_percent,
    ) {}
}
