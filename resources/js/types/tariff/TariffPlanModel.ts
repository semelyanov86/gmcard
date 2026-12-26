import type { TariffFeatureModel } from '@/types/tariff/TariffFeatureModel';
import type { TariffSubscriptionModel } from '@/types/tariff/TariffSubscriptionModel';

/** Mirrors App\Data\TariffPlanData */
export interface TariffPlanModel {
    id: number;
    slug: string;
    /** The terms of this plan apply to the signed-in user. A guest has no such plan */
    is_current: boolean;
    name: string;
    description: string | null;
    /** Price of the plan itself */
    subscription: TariffSubscriptionModel;
    ads_count: number;
    /** Rubles for one day of a promo in the banner */
    banner_price: number | null;
    /** Rubles for one day of a promo above the free limit */
    extra_ad_price: number;
    banner_slots_total: number;
    own_banner_slots_total: number;
    cashback_bonus_percent: number;
    auto_schedule_enabled: boolean;
    auto_restart_enabled: boolean;
    auto_bump_enabled: boolean;
    features: TariffFeatureModel[];
}
