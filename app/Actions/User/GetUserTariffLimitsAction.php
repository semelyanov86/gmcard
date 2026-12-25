<?php

declare(strict_types=1);

namespace App\Actions\User;

use App\Data\UserTariffLimitsData;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * @method static UserTariffLimitsData run(User $user, ?int $exceptPromoId = null)
 */
final readonly class GetUserTariffLimitsAction
{
    use AsAction;

    /**
     * @param  int|null  $exceptPromoId  The promo that is being priced, it does not compete with itself
     */
    public function handle(User $user, ?int $exceptPromoId = null): UserTariffLimitsData
    {
        $tariff = $user->effectiveTariffPlan();
        $inBanner = $user->promos()
            ->holdingPlace()
            ->when($exceptPromoId !== null, static fn (Builder $query): Builder => $query->whereKeyNot($exceptPromoId))
            ->pluck('show_on_home');
        $activePromos = $inBanner->count();

        return new UserTariffLimitsData(
            activePromos: $activePromos,
            hasFreeSlot: $activePromos < ($tariff->ads_count ?? 0),
            firstAdFree: $activePromos === 0,
            adsLimit: $tariff->ads_count ?? 0,
            activeBanners: $inBanner->filter()->count(),
            bannersLimit: $tariff?->own_banner_slots_total,
            tariffPlanId: $tariff?->id,
            extraAdPrice: $tariff?->extra_ad_price->toCents(),
            bannerPrice: $tariff?->banner_price?->toCents(),
        );
    }
}
