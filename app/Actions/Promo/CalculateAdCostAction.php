<?php

declare(strict_types=1);

namespace App\Actions\Promo;

use App\Actions\User\GetUserTariffLimitsAction;
use App\Data\PromoCostData;
use App\Data\UserTariffLimitsData;
use App\Enums\Promo\PromoCostType;
use App\Models\Promo;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The price of a placement by the rules of the tariff plan:
 *
 * - the only promo of a user is free, whatever the plan is;
 * - then the places of the plan are free, they also cover the banner;
 * - above them a day costs "banner_price" in the banner and "extra_ad_price" elsewhere;
 * - nobody can order more places in the banner than the plan gives to one user;
 * - without a plan the terms of the plan "free" are used.
 *
 * @method static PromoCostData run(User $user, int $durationDays, bool $isShowInBanner = false, ?Promo $promo = null)
 */
final readonly class CalculateAdCostAction
{
    use AsAction;

    /**
     * @param  Promo|null  $promo  The stored promo that is being priced
     *
     * @throws ValidationException
     */
    public function handle(User $user, int $durationDays, bool $isShowInBanner = false, ?Promo $promo = null): PromoCostData
    {
        $limits = GetUserTariffLimitsAction::run($user, $promo?->id);

        if ($isShowInBanner && ! $limits->hasBannerSlot()) {
            throw ValidationException::withMessages([
                'show_in_banner' => __('promo.placement.banner_limit', ['max' => (int) $limits->bannersLimit]),
            ]);
        }

        $type = $this->getFreeType($limits, $promo) ?? ($isShowInBanner ? PromoCostType::BANNER : PromoCostType::EXTRA);

        return PromoCostData::forDays($type, $this->getDailyCost($type, $limits), $durationDays, $limits->tariffPlanId);
    }

    private function getFreeType(UserTariffLimitsData $limits, ?Promo $promo): ?PromoCostType
    {
        $heldType = $promo?->reservedPlacement()?->cost_type;

        return match (true) {
            // Promos sent later must not take away the free place that this one already holds.
            $heldType?->isFreePlace() => $heldType,
            $limits->firstAdFree => PromoCostType::FIRST_FREE,
            $limits->hasFreeSlot => PromoCostType::WITHIN_LIMIT,
            default => null,
        };
    }

    /**
     * @throws ValidationException
     */
    private function getDailyCost(PromoCostType $type, UserTariffLimitsData $limits): int
    {
        if ($type->isFreePlace()) {
            return 0;
        }

        return ($type === PromoCostType::BANNER ? $limits->bannerPrice : $limits->extraAdPrice)
            ?? throw ValidationException::withMessages(['placement' => __('promo.placement.unknown_price')]);
    }
}
