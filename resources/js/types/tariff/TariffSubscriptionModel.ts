/** See App\Enums\TariffPeriod */
export type TariffPeriod = 'month' | 'year';

/** Mirrors App\Data\TariffOfferData */
export interface TariffOfferModel {
    period: TariffPeriod;
    /** Rubles for one month of the period */
    monthly_price: number;
    discount_percent: number | null;
}

/** Mirrors App\Data\TariffSubscriptionData */
export interface TariffSubscriptionModel {
    is_free: boolean;
    /** False: a user leaves a request and an administrator changes the plan */
    can_buy_online: boolean;
    /** Empty when the plan is free or its price is not set */
    offers: TariffOfferModel[];
}
