<?php

declare(strict_types=1);

namespace App\Services\Promo;

use App\Actions\BonusBalance\DebitBonusBalanceAction;
use App\Actions\Payment\CreatePaymentAction;
use App\Actions\Promo\CalculateAdCostAction;
use App\Data\PaymentData;
use App\Data\PlacementOrderData;
use App\Data\PlacementQuoteData;
use App\Data\PromoCostData;
use App\Data\PromoPaymentData;
use App\Enums\Promo\PromoPlacementStatus;
use App\Exceptions\BonusBalanceException;
use App\Exceptions\InsufficientFundsException;
use App\Exceptions\PromoTransitionException;
use App\Models\Promo;
use App\Models\PromoPlacement;
use App\Models\User;
use App\ValueObjects\MoneyValueObject;
use Illuminate\Validation\ValidationException;

/**
 * Money and bonuses of placements. They are reserved when a promo is sent to moderation, charged when it is
 * published for the first time, and free again when it is rejected, withdrawn or deleted before that.
 *
 * App\Services\Promo\PromoLifecycle calls it together with the change of the status, and
 * App\Actions\Promo\DeletePromoAction before the deletion. Every method that changes something needs the locks
 * of App\Services\Promo\PromoTransaction.
 */
final readonly class PlacementBilling
{
    /**
     * The form shows the same calculation that the submission uses.
     *
     * @throws ValidationException
     */
    public function quote(Promo $promo, PlacementOrderData $order): PlacementQuoteData
    {
        $owner = User::query()->findOrFail($promo->user_id);
        $reserve = $promo->reservedPlacement();
        $availableMoney = MoneyValueObject::fromCents($owner->availableBalance()->toCents() + ($reserve->money_amount ?? 0));
        $availableBonuses = $owner->availableBonuses() + ($reserve->bonus_amount ?? 0);

        if ($promo->hasFixedPlacement()) {
            return new PlacementQuoteData(null, PromoPaymentData::withMoney(0), false, $availableMoney, $availableBonuses);
        }

        if ($reserve?->hasSameTerms($order)) {
            return new PlacementQuoteData(
                PromoCostData::fromPlacement($reserve),
                new PromoPaymentData($reserve->bonus_amount, MoneyValueObject::fromCents($reserve->money_amount)),
                true,
                $availableMoney,
                $availableBonuses,
            );
        }

        $cost = CalculateAdCostAction::run($owner, $order->days, $order->inBanner, $promo);
        $payment = $order->useBonuses
            ? PromoPaymentData::withBonuses($cost->totalCost, $availableBonuses)
            : PromoPaymentData::withMoney($cost->totalCost);

        return new PlacementQuoteData($cost, $payment, false, $availableMoney, $availableBonuses);
    }

    /**
     * Takes a place for a saved promo that goes to moderation, and reserves its price.
     *
     * @throws ValidationException
     */
    public function reserve(Promo $promo, PlacementOrderData $order): void
    {
        $quote = $this->quote($promo, $order);
        $cost = $quote->cost;

        if ($cost === null) {
            return;
        }

        if ($quote->isReserved) {
            $promo->placement?->update(['moderation_revision' => $promo->moderationRevision()]);

            return;
        }

        $this->ensurePriceIsConfirmed($quote, $order);
        $this->ensureMoneyIsEnough($quote);
        $this->release($promo);

        $placement = PromoPlacement::query()->create([
            'promo_id' => $promo->id,
            'user_id' => $promo->user_id,
            'tariff_plan_id' => $cost->tariffPlanId,
            'moderation_revision' => $promo->moderationRevision(),
            'status' => PromoPlacementStatus::RESERVED,
            'cost_type' => $cost->type,
            'days' => $order->days,
            'in_banner' => $order->inBanner,
            'uses_bonuses' => $order->useBonuses,
            'daily_cost' => $cost->dailyCost,
            'money_amount' => $quote->payment->money->toCents(),
            'bonus_amount' => $quote->payment->bonuses,
        ]);
        $this->changeReserves($placement, 1);

        $promo->placement()->associate($placement);
        $promo->daily_cost = MoneyValueObject::fromCents($cost->dailyCost);
        $promo->payment_required = ! $cost->isFree;
        $promo->save();
    }

    /**
     * Charges what was reserved. Does nothing for a placement that is already charged.
     *
     * @throws PromoTransitionException
     */
    public function settle(Promo $promo): void
    {
        $placement = $promo->reservedPlacement();

        if ($placement === null) {
            return;
        }

        $this->changeReserves($placement, -1);

        try {
            if ($placement->bonus_amount > 0) {
                DebitBonusBalanceAction::run($placement->user_id, $placement->bonus_amount);
            }

            $payment = $placement->money_amount > 0
                ? CreatePaymentAction::run(PaymentData::forPromoPlacement($placement, $promo->name))
                : null;
        } catch (InsufficientFundsException|BonusBalanceException) {
            throw PromoTransitionException::placementCannotBePaid();
        }

        $placement->update(['status' => PromoPlacementStatus::SETTLED, 'payment_id' => $payment?->id]);
    }

    /**
     * Gives the place and the reserve back. The changes of the promo are left to the caller to save.
     */
    public function release(Promo $promo): void
    {
        $placement = $promo->reservedPlacement();

        if ($placement === null) {
            return;
        }

        $this->changeReserves($placement, -1);
        $placement->update(['status' => PromoPlacementStatus::RELEASED]);

        $promo->placement()->dissociate();
        $promo->daily_cost = MoneyValueObject::fromCents(0);
        $promo->payment_required = false;
    }

    /**
     * @throws ValidationException
     */
    private function ensurePriceIsConfirmed(PlacementQuoteData $quote, PlacementOrderData $order): void
    {
        if (! $order->isConfirmed($quote->payment)) {
            throw ValidationException::withMessages(['placement' => __('promo.placement.price_changed', [
                'price' => $quote->payment->toDisplayValue(),
            ])]);
        }
    }

    /**
     * @throws ValidationException
     */
    private function ensureMoneyIsEnough(PlacementQuoteData $quote): void
    {
        if (! $quote->isEnoughMoney()) {
            throw ValidationException::withMessages(['balance' => __('promo.placement.not_enough_money', [
                'required' => $quote->payment->money->toDisplayValue(),
                'available' => $quote->availableMoney->toDisplayValue(),
            ])]);
        }
    }

    /**
     * @param  1|-1  $direction
     */
    private function changeReserves(PromoPlacement $placement, int $direction): void
    {
        if ($placement->money_amount === 0 && $placement->bonus_amount === 0) {
            return;
        }

        $owner = User::query()->lockForUpdate()->findOrFail($placement->user_id);

        $owner->forceFill([
            'reserved_balance' => $owner->reservedBalance()->toCents() + $direction * $placement->money_amount,
            'reserved_bonuses' => $owner->reservedBonuses() + $direction * $placement->bonus_amount,
        ])->save();
    }
}
