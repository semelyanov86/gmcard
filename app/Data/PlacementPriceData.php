<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\TariffPlan;
use App\Models\User;
use App\ValueObjects\MoneyValueObject;
use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The price of a placement as the promo form shows it. The form counts nothing itself.
 */
#[MapOutputName(SnakeCaseMapper::class)]
final class PlacementPriceData extends Data
{
    /**
     * @param  string|null  $total  Null when the owner pays nothing
     * @param  bool  $isFixed  The placement is already paid or runs, only its content can be changed
     * @param  string|null  $payment  How the total is divided between money and bonuses
     * @param  string|null  $shortage  The money that is missing
     * @param  int  $expectedMoney  The form sends it back as the price that its user saw
     * @param  int  $expectedBonuses  The same for the bonuses
     */
    public function __construct(
        public ?string $total,
        public bool $isFixed,
        public ?string $payment,
        public ?string $shortage,
        public string $explanation,
        public ?string $terms,
        public ?string $note,
        public string $balance,
        public ?string $reservedBalance,
        public int $availableBonuses,
        public int $expectedMoney,
        public int $expectedBonuses,
    ) {}

    public static function fromQuote(PlacementQuoteData $quote, User $owner): self
    {
        $cost = $quote->cost;
        $isFree = $cost === null || $cost->isFree;
        $money = $quote->payment->money;
        $reserved = $owner->reservedBalance();

        return new self(
            total: $isFree ? null : MoneyValueObject::fromCents($cost->totalCost)->toDisplayValue(),
            isFixed: $cost === null,
            payment: $isFree ? null : $quote->payment->toDisplayValue(),
            shortage: $quote->isEnoughMoney()
                ? null
                : MoneyValueObject::fromCents($money->toCents() - $quote->availableMoney->toCents())->toDisplayValue(),
            explanation: self::explain($cost),
            terms: self::describeTerms($cost, $owner),
            note: $isFree ? null : trans()->string($quote->isReserved ? 'promo.placement.reserved' : 'promo.placement.will_be_reserved'),
            balance: ($owner->balance ?? MoneyValueObject::fromCents(0))->toDisplayValue(),
            reservedBalance: $reserved->toCents() === 0 ? null : $reserved->toDisplayValue(),
            availableBonuses: $quote->availableBonuses,
            expectedMoney: $money->toCents(),
            expectedBonuses: $quote->payment->bonuses,
        );
    }

    private static function explain(?PromoCostData $cost): string
    {
        return trans()->string('promo.placement.explanation.' . ($cost->type->value ?? 'fixed'), [
            'price' => MoneyValueObject::fromCents($cost->dailyCost ?? 0)->toDisplayValue(),
            'days' => $cost->durationDays ?? 0,
        ]);
    }

    private static function describeTerms(?PromoCostData $cost, User $owner): ?string
    {
        $tariff = $cost === null ? null : TariffPlan::query()->find($cost->tariffPlanId);

        return $tariff === null
            ? null
            : trans()->string($owner->tariff_plan_id === null ? 'promo.placement.default_terms' : 'promo.placement.terms', ['tariff' => $tariff->name]);
    }
}
