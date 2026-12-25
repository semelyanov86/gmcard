<?php

declare(strict_types=1);

namespace App\Data;

use App\ValueObjects\MoneyValueObject;
use Spatie\LaravelData\Data;

/**
 * How the cost of a placement is divided between bonuses and money.
 */
final class PromoPaymentData extends Data
{
    /**
     * @param  int  $bonuses  Whole bonuses, one bonus pays one rouble
     * @param  MoneyValueObject  $money  The rest of the cost
     */
    public function __construct(
        public int $bonuses,
        public MoneyValueObject $money,
    ) {}

    /**
     * Bonuses are not divided, so an incomplete rouble takes a whole one: 70,50 ₽ cost 71 bonuses. When there
     * are fewer bonuses than that, all of them are spent and the rest is paid with money to the kopeck.
     *
     * @param  int  $totalCost  In kopecks
     */
    public static function withBonuses(int $totalCost, int $availableBonuses): self
    {
        $bonuses = min(max($availableBonuses, 0), intdiv($totalCost + 99, 100));

        return new self($bonuses, MoneyValueObject::fromCents(max($totalCost - $bonuses * 100, 0)));
    }

    /**
     * @param  int  $totalCost  In kopecks
     */
    public static function withMoney(int $totalCost): self
    {
        return new self(0, MoneyValueObject::fromCents($totalCost));
    }

    /**
     * For example "40,00 ₽ и 30 бонусов".
     */
    public function toDisplayValue(): string
    {
        $bonuses = trans_choice('promo.placement.bonuses', $this->bonuses);

        return match (true) {
            $this->bonuses === 0 => $this->money->toDisplayValue(),
            $this->money->toCents() === 0 => $bonuses,
            default => "{$this->money->toDisplayValue()} и {$bonuses}",
        };
    }
}
