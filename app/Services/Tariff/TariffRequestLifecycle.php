<?php

declare(strict_types=1);

namespace App\Services\Tariff;

use App\Data\TariffOrderData;
use App\Enums\TariffRequestStatus;
use App\Exceptions\TariffRequestException;
use App\Models\TariffPlan;
use App\Models\TariffPromoCode;
use App\Models\TariffRequest;
use App\Models\User;
use App\ValueObjects\MoneyValueObject;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Requests for tariff plans from the submission to the decision of an administrator. Nothing is charged: the
 * administrator checks the payment before connecting the plan.
 *
 * A user has at most one request that waits for a decision. The locks always go in one order: users by their ids,
 * then the promo code or the request.
 */
final readonly class TariffRequestLifecycle
{
    public function __construct(private TariffPricing $pricing) {}

    /**
     * Sends a request and spends a use of its promo code. A repetition of the same request changes nothing, another
     * one replaces the request that still waits.
     *
     * @param  int|null  $expectedTotal  The price that the user saw, in kopecks
     *
     * @throws ValidationException
     * @throws Throwable
     */
    public function submit(int $userId, int $planId, TariffOrderData $order, ?int $expectedTotal): TariffRequest
    {
        if (! TariffRequest::isTableReady()) {
            throw ValidationException::withMessages(['plan' => __('tariff.request.not_ready')]);
        }

        return DB::transaction(function () use ($userId, $planId, $order, $expectedTotal): TariffRequest {
            $user = User::query()->lockForUpdate()->findOrFail($userId);

            if ($order->promoCode !== null) {
                // Before any plain read: the first one of a MySQL transaction fixes the number of uses that it sees.
                TariffPromoCode::query()->where('code', $order->promoCode)->lockForUpdate()->first();
            }

            $plan = TariffPlan::query()->findOrFail($planId);

            if ($user->effectiveTariffPlan()?->id === $plan->id) {
                throw ValidationException::withMessages(['plan' => __('tariff.request.already_current')]);
            }

            $quote = $this->pricing->quote($user, $plan, $order);
            $pending = $user->tariffRequests()->where('status', TariffRequestStatus::PENDING)->first();

            if ($pending?->hasSameTerms($plan, $quote)) {
                return $pending;
            }

            if ($quote->total !== $expectedTotal) {
                throw ValidationException::withMessages(['expected_total' => $quote->total === null
                    ? __('tariff.request.price_removed')
                    : __('tariff.request.price_changed', ['price' => MoneyValueObject::fromCents($quote->total)->toDisplayValue()])]);
            }

            $pending?->update(['status' => TariffRequestStatus::CANCELLED, 'processed_at' => CarbonImmutable::now()]);

            return $user->tariffRequests()->create([
                'tariff_plan_id' => $plan->id,
                'plan_name' => $plan->name,
                'period' => $quote->period,
                'full_total' => $quote->fullTotal,
                'total' => $quote->total,
                'tariff_promo_code_id' => $quote->promoCode?->id,
                'promo_code' => $quote->promoCode?->code,
                'discount_percent' => $quote->promoCode?->discount_percent,
                'status' => TariffRequestStatus::PENDING,
            ]);
        });
    }

    /**
     * Gives the plan to the user.
     *
     * @throws TariffRequestException
     * @throws Throwable
     */
    public function connect(int $requestId, int $administratorId): void
    {
        $this->process($requestId, $administratorId, static function (TariffRequest $request, User $user): array {
            if ($request->tariff_plan_id === null) {
                throw TariffRequestException::planIsDeleted();
            }

            $user->forceFill(['tariff_plan_id' => $request->tariff_plan_id])->save();

            return ['status' => TariffRequestStatus::CONNECTED];
        });
    }

    /**
     * @throws TariffRequestException
     * @throws Throwable
     */
    public function reject(int $requestId, int $administratorId, string $reason): void
    {
        $this->process($requestId, $administratorId, static fn (): array => [
            'status' => TariffRequestStatus::REJECTED,
            'rejection_reason' => $reason,
        ]);
    }

    /**
     * Withdraws the request of the user.
     *
     * @throws TariffRequestException
     * @throws Throwable
     */
    public function cancel(int $requestId): void
    {
        $this->process($requestId, null, static fn (): array => ['status' => TariffRequestStatus::CANCELLED]);
    }

    /**
     * @param  int|null  $administratorId  Null when the user does it
     * @param  Closure(TariffRequest, User): array<string, mixed>  $decide  Returns the new values of the request
     *
     * @throws TariffRequestException
     * @throws Throwable
     */
    private function process(int $requestId, ?int $administratorId, Closure $decide): void
    {
        $userId = TariffRequest::query()->select(['id', 'user_id'])->findOrFail($requestId)->user_id;

        DB::transaction(static function () use ($requestId, $administratorId, $decide, $userId): void {
            $users = User::query()->whereKey(array_filter([$userId, $administratorId]))->orderBy('id')->lockForUpdate()->get();
            $request = TariffRequest::query()->lockForUpdate()->findOrFail($requestId);

            if (! $request->isPending()) {
                throw TariffRequestException::isAlreadyProcessed();
            }

            $request->update([
                ...$decide($request, $users->findOrFail($userId)),
                'processed_by' => $administratorId,
                'processed_at' => CarbonImmutable::now(),
            ]);
        });
    }
}
