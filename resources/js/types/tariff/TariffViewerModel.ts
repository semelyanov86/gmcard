import type { TariffPeriod } from '@/types/tariff/TariffSubscriptionModel';

/** Mirrors App\Data\TariffRequestSummaryData */
export interface TariffRequestModel {
    id: number;
    /** Null when the plan has been deleted */
    plan_id: number | null;
    plan_name: string;
    period: TariffPeriod | null;
    /** For the whole period, null when the plan is free or has no price */
    total: string | null;
    promo_code: string | null;
    /** See App\Enums\TariffRequestStatus */
    status: 'pending' | 'connected' | 'rejected' | 'cancelled';
    rejection_reason: string | null;
}

/** Mirrors App\Data\TariffViewerData, a guest has none */
export interface TariffViewerModel {
    /** False when the terms of the free plan only apply because nobody has set a plan */
    has_plan: boolean;
    /** The last request while it waits or after it was rejected */
    request: TariffRequestModel | null;
}
