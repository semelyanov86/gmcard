<?php

declare(strict_types=1);

namespace App\ValueObjects;

use InvalidArgumentException;
use JsonSerializable;
use Money\Currency;
use Money\Money;
use Spatie\LaravelData\Casts\Cast;
use Spatie\LaravelData\Support\Creation\CreationContext;
use Spatie\LaravelData\Support\DataProperty;
use Stringable;

final readonly class MoneyValueObject implements Cast, JsonSerializable, Stringable
{
    public function __construct(
        private Money $money
    ) {}

    /**
     * @param  non-empty-string  $currency
     */
    public static function fromString(string $amount, string $currency = 'RUB'): self
    {
        if (! preg_match('/^[0-9]+[.,]?[0-9]*$/', mb_trim($amount))) {
            throw new InvalidArgumentException("Invalid amount format: {$amount}. Only numbers, dots and commas are allowed.");
        }

        /** @var numeric-string $normalizedAmount */
        $normalizedAmount = str_replace(',', '.', mb_trim($amount));
        $amountInMinorUnits = bcround(bcmul($normalizedAmount, '100', mb_strlen($normalizedAmount)));

        return new self(new Money($amountInMinorUnits, new Currency($currency)));
    }

    /**
     * @param  non-empty-string  $currency
     */
    public static function fromCents(int $cents, string $currency = 'RUB'): self
    {
        return new self(new Money($cents, new Currency($currency)));
    }

    /**
     * The exact amount in kopecks, as it is stored in the database.
     */
    public function toCents(): int
    {
        return (int) $this->money->getAmount();
    }

    public function toString(): string
    {
        return (string) ($this->money->getAmount() / 100);
    }

    public function toFloat(): float
    {
        return (float) $this->toString();
    }

    public function toWholeRoubles(): int
    {
        return (int) round($this->toFloat());
    }

    public function getCurrency(): string
    {
        return $this->money->getCurrency()->getCode();
    }

    public function getMoney(): Money
    {
        return $this->money;
    }

    public function toDisplayValue(): string
    {
        $amountInRubles = ((int) $this->money->getAmount()) / 100;
        $formatted = number_format($amountInRubles, 2, ',', "\u{A0}");

        return $formatted . "\u{A0}₽";
    }

    /** @phpstan-ignore-next-line */
    public function cast(DataProperty $property, mixed $value, array $properties, CreationContext $context): mixed
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof self) {
            return $value;
        }

        if (is_array($value) && isset($value['amount'])) {
            $amount = $value['amount'];
            $currency = $value['currency'] ?? 'RUB';

            if (! is_numeric($amount)) {
                return null;
            }

            $currency = match ($currency) {
                '%' => 'PCT',
                '₽' => 'RUB',
                default => $currency,
            };

            if (! is_string($currency) || $currency === '') {
                return null;
            }

            return self::fromString((string) $amount, $currency);
        }

        if (is_string($value) || is_numeric($value)) {
            return self::fromString((string) $value);
        }

        return null;
    }

    public function __toString(): string
    {
        return (string) $this->toString();
    }

    public function jsonSerialize(): float
    {
        return $this->toFloat();
    }
}
