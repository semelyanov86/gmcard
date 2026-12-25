<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\TariffPlan;
use Spatie\LaravelData\Data;

final class TariffPlanData extends Data
{
    /**
     * @param  float  $extra_ad_price  Rubles for one day of a promo above the free limit
     * @param  float|null  $banner_price  Rubles for one day of a promo in the banner, null when it is not set
     * @param  list<TariffFeatureData>  $features
     */
    public function __construct(
        public int $id,
        public string $slug,
        public bool $is_current,
        public string $name,
        public ?string $description,
        public TariffSubscriptionData $subscription,
        public float $extra_ad_price,
        public ?float $banner_price,
        public int $ads_count,
        public int $banner_slots_total,
        public int $own_banner_slots_total,
        public float $cashback_bonus_percent,
        public bool $auto_schedule_enabled,
        public bool $auto_restart_enabled,
        public bool $auto_bump_enabled,
        public array $features,
    ) {}

    public static function fromModel(TariffPlan $plan, bool $isCurrent): self
    {
        return new self(
            id: $plan->id,
            slug: $plan->slug,
            is_current: $isCurrent,
            name: $plan->name,
            description: $plan->description,
            subscription: TariffSubscriptionData::fromModel($plan),
            extra_ad_price: $plan->extra_ad_price->toFloat(),
            banner_price: $plan->banner_price?->toFloat(),
            ads_count: $plan->ads_count,
            banner_slots_total: $plan->banner_slots_total,
            own_banner_slots_total: $plan->own_banner_slots_total,
            cashback_bonus_percent: (float) $plan->cashback_bonus_percent,
            auto_schedule_enabled: $plan->auto_schedule_enabled,
            auto_restart_enabled: $plan->auto_restart_enabled,
            auto_bump_enabled: $plan->auto_bump_enabled,
            features: self::features($plan),
        );
    }

    /**
     * @return list<TariffFeatureData>
     */
    private static function features(TariffPlan $plan): array
    {
        $features = [];

        foreach ($plan->features as $feature) {
            $features[] = new TariffFeatureData(
                id: $feature->id,
                system_name: $feature->system_name,
                display_name: $feature->display_name,
                description: $feature->description,
                category: $feature->category,
                is_included: (bool) $feature->pivot->getAttribute('is_included'),
            );
        }

        return $features;
    }
}
