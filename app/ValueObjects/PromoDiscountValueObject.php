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
    /** The largest whole number that fits promos.discount_amount. */
    public const int MAX_AMOUNT = 99_999_999;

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
        // The spaces belong to the number only between groups of three digits, like in "1 000₽".
        if ($value === null || preg_match('/(\d{1,3}(?:\h\d{3})+(?!\d)|\d+)([.,]\d+)?\s*(%|₽)?/u', $value, $matches) !== 1) {
            return null;
        }

        $amount = preg_replace('/\h/u', '', $matches[1]) . str_replace(',', '.', $matches[2] ?? '');

        return new self((float) $amount, ($matches[3] ?? self::PERCENT) === self::ROUBLE);
    }

    public function fitsColumns(): bool
    {
        return $this->amount <= self::MAX_AMOUNT;
    }

    /**
     * What the filters of the lists compare.
     *
     * @return array{discount_amount: float, discount_currency: string}
     */
    public function filterAttributes(): array
    {
        return [
            'discount_amount' => $this->amount,
            'discount_currency' => $this->isInRubles ? 'RUB' : 'PCT',
        ];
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
            ...$this->filterAttributes(),
        ];
    }

    private function unit(): string
    {
        return $this->isInRubles ? self::ROUBLE : self::PERCENT;
    }
}
