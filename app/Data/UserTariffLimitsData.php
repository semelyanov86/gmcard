<?php

declare(strict_types=1);

namespace App\Data;

use Spatie\LaravelData\Data;

/**
 * Terms on which a user places promos, and the places that are already taken.
 */
final class UserTariffLimitsData extends Data
{
    /**
     * @param  int  $activePromos  Promos that hold a place: shown now, starting later or waiting for the moderation
     * @param  int  $activeBanners  Those of them that are ordered in the banner
     * @param  int|null  $bannersLimit  Null when there is no plan to take the terms from
     * @param  int|null  $extraAdPrice  One day above the free limit, in kopecks
     * @param  int|null  $bannerPrice  One day in the banner above the free limit, in kopecks
     */
    public function __construct(
        public int $activePromos,
        public bool $hasFreeSlot,
        public bool $firstAdFree,
        public int $adsLimit,
        public int $activeBanners = 0,
        public ?int $bannersLimit = null,
        public ?int $tariffPlanId = null,
        public ?int $extraAdPrice = null,
        public ?int $bannerPrice = null,
    ) {}

    public function hasBannerSlot(): bool
    {
        return $this->bannersLimit === null || $this->activeBanners < $this->bannersLimit;
    }
}
