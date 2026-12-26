<?php

declare(strict_types=1);

namespace App\Services\Tariff;

use App\Data\TariffOrderData;
use App\Data\TariffQuoteData;
use App\Enums\TariffPeriod;
use App\Models\TariffPlan;
use App\Models\TariffPromoCode;
use App\Models\TariffRequest;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * What a tariff plan costs a user. The request form and the submission use the same calculation. Changes nothing.
 */
final readonly class TariffPricing
{
    /**
     * @throws ValidationException
     */
    public function quote(User $user, TariffPlan $plan, TariffOrderData $order): TariffQuoteData
    {
        $period = $this->getSoldPeriod($plan, $order->period);

        if ($period === null) {
            $this->ensureNoPromoCode($order);
            $total = $plan->isFree() ? 0 : null;

            return new TariffQuoteData(null, $total, $total);
        }

        $fullTotal = (int) $plan->monthlyPriceFor($period) * $period->months();
        $promoCode = $order->promoCode === null ? null : $this->findPromoCode($order->promoCode, $user, $plan, $period);

        return new TariffQuoteData(
            period: $period,
            fullTotal: $fullTotal,
            total: $fullTotal - intdiv($fullTotal * ($promoCode->discount_percent ?? 0), 100),
            promoCode: $promoCode,
        );
    }

    /**
     * @return TariffPeriod|null Null when the plan has no price for any period
     *
     * @throws ValidationException
     */
    private function getSoldPeriod(TariffPlan $plan, ?TariffPeriod $period): ?TariffPeriod
    {
        $soldPeriods = $plan->soldPeriods();

        if ($soldPeriods === []) {
            return null;
        }

        return in_array($period, $soldPeriods, true)
            ? $period
            : throw ValidationException::withMessages(['period' => __('tariff.request.unknown_period')]);
    }

    /**
     * @throws ValidationException
     */
    private function ensureNoPromoCode(TariffOrderData $order): void
    {
        if ($order->promoCode !== null) {
            throw $this->refuse('no_price');
        }
    }

    /**
     * @throws ValidationException
     */
    private function findPromoCode(string $code, User $user, TariffPlan $plan, TariffPeriod $period): TariffPromoCode
    {
        if (! TariffRequest::isTableReady()) {
            throw $this->refuse('not_ready');
        }

        $promoCode = TariffPromoCode::query()->where('code', $code)->first();

        return match (true) {
            $promoCode === null, ! $promoCode->isValidNow() => throw $this->refuse('unknown'),
            ! $promoCode->worksFor($plan, $period) => throw $this->refuse('other_plan'),
            $promoCode->once_per_user && $promoCode->isUsedBy($user) => throw $this->refuse('already_used'),
            ! $promoCode->hasUsesLeftFor($user) => throw $this->refuse('no_uses_left'),
            default => $promoCode,
        };
    }

    private function refuse(string $reason): ValidationException
    {
        return ValidationException::withMessages(['promo_code' => __("tariff.promo_code.{$reason}")]);
    }
}
