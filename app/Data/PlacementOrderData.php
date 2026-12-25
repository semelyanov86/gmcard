<?php

declare(strict_types=1);

namespace App\Data;

use Spatie\LaravelData\Data;

/**
 * What the owner of a promo orders with its form, and the price that the form showed.
 */
final class PlacementOrderData extends Data
{
    /**
     * @param  int|null  $expectedMoney  In kopecks, null when the owner saw no price
     * @param  int|null  $expectedBonuses  Null when the owner saw no price
     */
    public function __construct(
        public int $days,
        public bool $inBanner,
        public bool $useBonuses = false,
        public ?int $expectedMoney = null,
        public ?int $expectedBonuses = null,
    ) {}

    public static function fromForm(CreatePromoData $form): self
    {
        return new self(
            days: $form->durationDays,
            inBanner: $form->showInBanner ?? false,
            useBonuses: $form->useBonusBalance ?? false,
            expectedMoney: $form->expectedMoney,
            expectedBonuses: $form->expectedBonuses,
        );
    }

    /**
     * A price that was not shown can only be zero.
     */
    public function isConfirmed(PromoPaymentData $payment): bool
    {
        return $payment->money->toCents() === ($this->expectedMoney ?? 0)
            && $payment->bonuses === ($this->expectedBonuses ?? 0);
    }
}
