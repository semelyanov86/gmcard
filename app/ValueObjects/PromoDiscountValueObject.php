<?php

declare(strict_types=1);

namespace App\ValueObjects;

/**
 * Size of a discount or a cashback, in percent or in roubles.
 *
 * It is stored as a text for display, for example "25%" or "500₽", and as separate columns for the filters.
 */
final readonly class PromoDiscountValueObject
{
    private const string PERCENT = '%';

    private const string ROUBLE = '₽';

    private function __construct(
        private float $amount,
        private bool $isInRubles,
    ) {}

    public static function fromForm(?MoneyValueObject $value): ?self
    {
        return $value === null ? null : new self($value->toFloat(), $value->getCurrency() === 'RUB');
    }

    /**
     * An administrator can write any text, a number without a unit means percent.
     */
    public static function fromStored(?string $value): ?self
    {
        if ($value === null || preg_match('/([\d.,]+)\s*(%|₽)?/u', $value, $matches) !== 1) {
            return null;
        }

        return new self((float) str_replace(',', '.', $matches[1]), ($matches[2] ?? self::PERCENT) === self::ROUBLE);
    }

    /**
     * @return array{amount: float, currency: string}
     */
    public function toForm(): array
    {
        return ['amount' => $this->amount, 'currency' => $this->unit()];
    }

    /**
     * @return array{discount: string, amount: MoneyValueObject|null, discount_amount: float, discount_currency: string}
     */
    public function toAttributes(): array
    {
        return [
            'discount' => $this->amount . $this->unit(),
            'amount' => $this->isInRubles ? MoneyValueObject::fromCents((int) round($this->amount * 100)) : null,
            'discount_amount' => $this->amount,
            'discount_currency' => $this->isInRubles ? 'RUB' : 'PCT',
        ];
    }

    private function unit(): string
    {
        return $this->isInRubles ? self::ROUBLE : self::PERCENT;
    }
}
