<?php

declare(strict_types=1);

namespace App\Data\Modals;

use App\Data\TariffOfferData;
use App\Data\TariffOrderData;
use App\Data\TariffPriceData;
use App\Data\TariffRequestSummaryData;
use App\Data\TariffSubscriptionData;
use App\Data\TariffViewerData;
use App\Enums\TariffPeriod;
use App\Models\TariffPlan;
use App\Models\User;
use App\Services\Tariff\TariffPricing;
use Illuminate\Validation\ValidationException;
use Spatie\LaravelData\Data;

final class TariffRequestModalData extends Data
{
    /**
     * @param  bool  $is_current  The terms of this plan already apply, so there is nothing to ask for
     * @param  list<TariffOfferData>  $offers
     * @param  TariffRequestSummaryData|null  $pending_request  The new request replaces it
     */
    public function __construct(
        public string $plan_slug,
        public string $plan_name,
        public bool $is_current,
        public array $offers,
        public ?TariffPeriod $period,
        public TariffPriceData $price,
        public bool $has_promo_code,
        public ?TariffRequestSummaryData $pending_request,
    ) {}

    /**
     * @param  TariffPeriod|null  $period  What was chosen on the page. Another one is taken when the plan has no such period
     *
     * @throws ValidationException
     */
    public static function fromPlan(TariffPlan $plan, User $user, ?TariffPeriod $period, bool $hasPromoCode): self
    {
        $soldPeriods = $plan->soldPeriods();
        $period = in_array($period, $soldPeriods, true) ? $period : ($soldPeriods[0] ?? null);
        $request = TariffViewerData::fromUser($user)->request;

        return new self(
            plan_slug: $plan->slug,
            plan_name: $plan->name,
            is_current: $user->effectiveTariffPlan()?->id === $plan->id,
            offers: TariffSubscriptionData::fromModel($plan)->offers,
            period: $period,
            price: TariffPriceData::fromQuote(resolve(TariffPricing::class)->quote($user, $plan, new TariffOrderData($period))),
            has_promo_code: $hasPromoCode && $period !== null,
            pending_request: $request?->isPending() ? $request : null,
        );
    }
}
