<?php

declare(strict_types=1);

namespace App\Data;

use App\ValueObjects\MoneyValueObject;
use Spatie\LaravelData\Data;

/**
 * What a promo costs if it is sent to moderation now.
 */
final class PlacementQuoteData extends Data
{
    /**
     * @param  PromoCostData|null  $cost  Null for a placement that is already paid or runs, its owner pays nothing more
     * @param  bool  $isReserved  The same placement already waits for the moderation, so its reserve stays
     * @param  MoneyValueObject  $availableMoney  Includes the current reserve of this promo
     * @param  int  $availableBonuses  Includes the current reserve of this promo
     */
    public function __construct(
        public ?PromoCostData $cost,
        public PromoPaymentData $payment,
        public bool $isReserved,
        public MoneyValueObject $availableMoney,
        public int $availableBonuses,
    ) {}

    public function isEnoughMoney(): bool
    {
        return $this->payment->money->toCents() <= $this->availableMoney->toCents();
    }
}
