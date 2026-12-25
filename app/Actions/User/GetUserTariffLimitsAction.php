<?php

declare(strict_types=1);

namespace App\Actions\User;

use App\Models\User;
use App\Models\TariffPlan;
use App\Data\UserTariffLimitsData;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * @method static UserTariffLimitsData run(User $user)
 */
final readonly class GetUserTariffLimitsAction
{
    use AsAction;

    public function handle(User $user): UserTariffLimitsData
    {
        $placedPromosCount = $this->getPlacedPromosCount($user);
        $tariff = $user->tariffPlan;

        return new UserTariffLimitsData(
            activePromos: $placedPromosCount,
            hasFreeSlot: $this->canCreateFreeAd($user, $placedPromosCount, $tariff),
            firstAdFree: $placedPromosCount === 0,
            adsLimit: $tariff->ads_count ?? 0,
        );
    }

    private function getPlacedPromosCount(User $user): int
    {
        return $user->placedPromos()->count();
    }

    private function canCreateFreeAd(User $user, int $placedPromosCount, ?TariffPlan $tariff): bool
    {
        if (! $tariff) {
            return false;
        }

        return $placedPromosCount < $tariff->ads_count;
    }
}
