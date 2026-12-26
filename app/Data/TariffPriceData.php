<?php

declare(strict_types=1);

namespace App\Data;

use App\ValueObjects\MoneyValueObject;
use Spatie\LaravelData\Data;

/**
 * Price of a tariff plan as the request form shows it. The form counts nothing itself.
 */
final class TariffPriceData extends Data
{
    /**
     * @param  string|null  $total  For the whole period, null when the plan has no price
     * @param  string|null  $full_total  The same without the promo code, null when there is no discount
     * @param  int|null  $expected_total  The form sends it back as the price that its user saw
     */
    public function __construct(
        public ?string $total,
        public ?string $full_total,
        public ?string $promo_code,
        public ?int $discount_percent,
        public ?int $expected_total,
    ) {}

    public static function fromQuote(TariffQuoteData $quote): self
    {
        return new self(
            total: self::format($quote->total),
            full_total: $quote->promoCode === null ? null : self::format($quote->fullTotal),
            promo_code: $quote->promoCode?->code,
            discount_percent: $quote->promoCode?->discount_percent,
            expected_total: $quote->total,
        );
    }

    private static function format(?int $kopecks): ?string
    {
        return $kopecks === null ? null : MoneyValueObject::fromCents($kopecks)->toDisplayValue();
    }
}
