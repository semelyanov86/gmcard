import type { TariffPlanModel } from '@/types/tariff/TariffPlanModel';
import type { TariffPeriod } from '@/types/tariff/TariffSubscriptionModel';
import type { TariffViewerModel } from '@/types/tariff/TariffViewerModel';

/**
 * What a plan is for the visitor:
 * - guest: nobody is signed in, so no plan is called active;
 * - active: an administrator has set this plan;
 * - default: no plan is set, so the terms of the free one apply;
 * - requested: the request for this plan waits for an administrator;
 * - available: the plan can be requested.
 */
export type TariffPlanState = 'guest' | 'active' | 'default' | 'requested' | 'available';

/** How the card of a plan looks. The plans come from the admin panel, so an unknown one has a look too. */
export interface TariffPlanLook {
    image: string;
    glow: string;
    isDark: boolean;
    isPopular: boolean;
    tagline: string | null;
}

const LOOKS = new Map<string, TariffPlanLook>([
    [
        'free',
        {
            image: '/images/svg/saleBlocks/GR.svg',
            glow: '0 -3px 10px rgb(255 255 255 / 75%)',
            isDark: false,
            isPopular: false,
            tagline: 'Мне только посмотреть',
        },
    ],
    [
        'pro',
        {
            image: '/images/svg/saleBlocks/YR.svg',
            glow: '0 -3px 15px rgb(244 185 16)',
            isDark: true,
            isPopular: true,
            tagline: 'Уже посмотрел',
        },
    ],
    [
        'expert',
        {
            image: '/images/svg/saleBlocks/BR.svg',
            glow: '0 -3px 15px rgb(62 119 220)',
            isDark: false,
            isPopular: false,
            tagline: 'Знаю чего хочу',
        },
    ],
]);

const OTHER_LOOK: TariffPlanLook = {
    image: '/images/svg/saleBlocks/GR.svg',
    glow: '0 -3px 10px rgb(255 255 255 / 75%)',
    isDark: false,
    isPopular: false,
    tagline: null,
};

export const PERIOD_NAMES: Record<TariffPeriod, string> = { month: '1 месяц', year: '1 год' };

/** A value of the comparison table: yes, no or a text. */
type ComparisonValue = boolean | string;

const COMPARISON_VALUES = new Map<string, (plan: TariffPlanModel) => ComparisonValue>([
    ['free_promos_limit', (plan) => String(plan.ads_count)],
    ['extra_ad_price', (plan) => pricePerDay(plan.extra_ad_price)],
    ['banner_price', (plan) => pricePerDay(plan.banner_price)],
    ['banner_slots_total', (plan) => String(plan.banner_slots_total)],
    ['own_banner_slots_total', (plan) => `${plan.own_banner_slots_total} (если есть место)`],
    ['cashback_bonus', (plan) => `${formatNumber(plan.cashback_bonus_percent)}%`],
    ['auto_schedule_enabled', (plan) => plan.auto_schedule_enabled],
    ['auto_restart_enabled', (plan) => plan.auto_restart_enabled],
    ['auto_bump_enabled', (plan) => plan.auto_bump_enabled],
]);

export function planLook(plan: TariffPlanModel): TariffPlanLook {
    return LOOKS.get(plan.slug) ?? OTHER_LOOK;
}

export function planStateOf(plan: TariffPlanModel, viewer: TariffViewerModel | null): TariffPlanState {
    if (viewer === null) {
        return 'guest';
    }

    if (plan.is_current) {
        return viewer.has_plan ? 'active' : 'default';
    }

    return viewer.request?.status === 'pending' && viewer.request.plan_id === plan.id ? 'requested' : 'available';
}

/** The fields of a plan have their own rows, every other row is a feature that the plan has or does not have. */
export function comparisonValue(plan: TariffPlanModel, systemName: string): ComparisonValue {
    const describe = COMPARISON_VALUES.get(systemName);

    return describe ? describe(plan) : plan.features.some((feature) => feature.system_name === systemName && feature.is_included);
}

/** Whole rubles are shown without kopecks. */
export function formatRubles(rubles: number): string {
    return `${formatNumber(rubles, Number.isInteger(rubles) ? 0 : 2)} ₽`;
}

function pricePerDay(rubles: number | null): string {
    return rubles === null ? 'не указана' : `${formatRubles(rubles)} в день`;
}

function formatNumber(value: number, minimumFractionDigits = 0): string {
    return value.toLocaleString('ru-RU', { minimumFractionDigits, maximumFractionDigits: 2 });
}
